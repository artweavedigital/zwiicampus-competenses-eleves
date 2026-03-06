<?php
class competences extends common
{
    const VERSION = '1.0.0';
    const REALNAME = 'Compétences';
    const DATADIRECTORY = 'site/data/competences';

    public static $actions = [
        'index' => self::ROLE_VISITOR,
        'config' => self::ROLE_EDITOR,
    ];

    public static $viewData = [];
    private $storagePath;

    public function __construct()
    {
        parent::__construct();
        $this->storagePath = self::DATADIRECTORY;
        $this->ensureStorage();
    }

    public function index()
    {
        $courseId = self::$siteContent ?: 'home';
        $assignments = $this->readJson('assignments.json');
        $refs = $this->readJson('referentiels.json');
        $validations = $this->readJson('validations.json');
        $settings = $this->readJson('settings.json');

        $assignedRefIds = $assignments['courses'][$courseId]['referentiels'] ?? [];
        $selectedItemIds = $assignments['courses'][$courseId]['selected_items'] ?? [];
        $resources = $assignments['courses'][$courseId]['resources'] ?? [];
        $userId = $this->getUser('id');
        $role = (int) $this->getUser('role');

        $allItems = $this->flattenItemsFromReferentiels($refs, $assignedRefIds);
        if (!empty($selectedItemIds)) {
            $allItems = array_filter($allItems, function ($item) use ($selectedItemIds) {
                return in_array($item['id'], $selectedItemIds, true);
            });
        }

        $userValidations = $validations['courses'][$courseId][$userId] ?? [];
        $progress = $this->computeProgress($allItems, $userValidations);
        $students = $this->getData(['enrolment', $courseId]) ?? [];
        $teacherRows = [];
        if ($role >= self::ROLE_EDITOR && is_array($students)) {
            foreach ($students as $studentId => $value) {
                $studentValidations = $validations['courses'][$courseId][$studentId] ?? [];
                $studentProgress = $this->computeProgress($allItems, $studentValidations);
                $teacherRows[] = [
                    'id' => $studentId,
                    'name' => trim(($this->getData(['user', $studentId, 'firstname']) ?? '') . ' ' . ($this->getData(['user', $studentId, 'lastname']) ?? '')) ?: $studentId,
                    'progress' => $studentProgress,
                ];
            }
        }

        self::$viewData = [
            'courseId' => $courseId,
            'courseTitle' => $this->getData(['course', $courseId, 'title']) ?? 'Accueil',
            'assignedRefs' => $this->resolveReferentiels($refs, $assignedRefIds),
            'resources' => $resources,
            'items' => $allItems,
            'progress' => $progress,
            'userValidations' => $userValidations,
            'teacherRows' => $teacherRows,
            'isTeacher' => $role >= self::ROLE_EDITOR,
            'settings' => $settings,
            'currentUser' => $userId,
        ];

        $this->addOutput([
            'showBarEditButton' => $role >= self::ROLE_EDITOR,
            'showPageContent' => true,
            'view' => 'index'
        ]);
    }

    public function config()
    {
        if ($this->getUser('permission', __CLASS__, __FUNCTION__) !== true) {
            return;
        }

        $courseId = self::$siteContent ?: 'home';
        $action = $this->getUrl(2) ?: 'dashboard';
        $targetId = $this->getUrl(3) ?: null;

        $refs = $this->readJson('referentiels.json');
        $assignments = $this->readJson('assignments.json');
        $validations = $this->readJson('validations.json');
        $settings = $this->readJson('settings.json');

        if ($this->isPost()) {
            $postAction = $this->getInput('competencesAction');
            switch ($postAction) {
                case 'saveSettings':
                    $settings['validation_rule'] = $this->getInput('competencesValidationRule') ?: 'all';
                    $settings['default_threshold'] = (int) ($this->getInput('competencesDefaultThreshold') ?: 70);
                    $settings['badge_label'] = trim((string) $this->getInput('competencesBadgeLabel'));
                    $this->writeJson('settings.json', $settings);
                    return $this->redirectConfig('Paramètres enregistrés');

                case 'saveReferentiel':
                    $refId = $this->slug($this->getInput('competencesRefId') ?: uniqid('ref_'));
                    $existing = $refs['items'][$refId] ?? ['blocs' => []];
                    $refs['items'][$refId] = [
                        'id' => $refId,
                        'nom' => trim((string) $this->getInput('competencesRefNom')),
                        'code' => trim((string) $this->getInput('competencesRefCode')),
                        'description' => trim((string) $this->getInput('competencesRefDescription')),
                        'blocs' => $existing['blocs'] ?? [],
                    ];
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Référentiel enregistré', 'config/editRef/' . $refId);

                case 'deleteReferentiel':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    unset($refs['items'][$refId]);
                    foreach (($assignments['courses'] ?? []) as $cId => $courseData) {
                        $assignments['courses'][$cId]['referentiels'] = array_values(array_filter($courseData['referentiels'] ?? [], fn($id) => $id !== $refId));
                    }
                    $this->writeJson('referentiels.json', $refs);
                    $this->writeJson('assignments.json', $assignments);
                    return $this->redirectConfig('Référentiel supprimé');

                case 'saveBloc':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId') ?: uniqid('bloc_'));
                    if (!isset($refs['items'][$refId])) {
                        return $this->redirectConfig('Référentiel introuvable');
                    }
                    $existing = $refs['items'][$refId]['blocs'][$blocId] ?? ['competences' => []];
                    $refs['items'][$refId]['blocs'][$blocId] = [
                        'id' => $blocId,
                        'titre' => trim((string) $this->getInput('competencesBlocTitre')),
                        'code' => trim((string) $this->getInput('competencesBlocCode')),
                        'competences' => $existing['competences'] ?? [],
                    ];
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Bloc enregistré', 'config/editRef/' . $refId);

                case 'deleteBloc':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId'));
                    unset($refs['items'][$refId]['blocs'][$blocId]);
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Bloc supprimé', 'config/editRef/' . $refId);

                case 'saveCompetence':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId'));
                    $competenceId = $this->slug($this->getInput('competencesCompetenceId') ?: uniqid('comp_'));
                    $existing = $refs['items'][$refId]['blocs'][$blocId]['competences'][$competenceId] ?? ['items' => []];
                    $refs['items'][$refId]['blocs'][$blocId]['competences'][$competenceId] = [
                        'id' => $competenceId,
                        'nom' => trim((string) $this->getInput('competencesCompetenceNom')),
                        'description' => trim((string) $this->getInput('competencesCompetenceDescription')),
                        'items' => $existing['items'] ?? [],
                    ];
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Compétence enregistrée', 'config/editRef/' . $refId);

                case 'deleteCompetence':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId'));
                    $competenceId = $this->slug($this->getInput('competencesCompetenceId'));
                    unset($refs['items'][$refId]['blocs'][$blocId]['competences'][$competenceId]);
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Compétence supprimée', 'config/editRef/' . $refId);

                case 'saveItem':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId'));
                    $competenceId = $this->slug($this->getInput('competencesCompetenceId'));
                    $itemId = $this->slug($this->getInput('competencesItemId') ?: uniqid('item_'));
                    $refs['items'][$refId]['blocs'][$blocId]['competences'][$competenceId]['items'][$itemId] = [
                        'id' => $itemId,
                        'libelle' => trim((string) $this->getInput('competencesItemLibelle')),
                        'seuil' => (int) ($this->getInput('competencesItemSeuil') ?: $settings['default_threshold'] ?? 70),
                    ];
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Item enregistré', 'config/editRef/' . $refId);

                case 'deleteItem':
                    $refId = $this->slug($this->getInput('competencesRefId'));
                    $blocId = $this->slug($this->getInput('competencesBlocId'));
                    $competenceId = $this->slug($this->getInput('competencesCompetenceId'));
                    $itemId = $this->slug($this->getInput('competencesItemId'));
                    unset($refs['items'][$refId]['blocs'][$blocId]['competences'][$competenceId]['items'][$itemId]);
                    $this->writeJson('referentiels.json', $refs);
                    return $this->redirectConfig('Item supprimé', 'config/editRef/' . $refId);

                case 'saveAssignment':
                    $selectedRefs = $this->normalizeArray($_POST['competencesRefs'] ?? []);
                    $selectedItems = $this->normalizeArray($_POST['competencesItems'] ?? []);
                    $assignments['courses'][$courseId]['referentiels'] = $selectedRefs;
                    $assignments['courses'][$courseId]['selected_items'] = $selectedItems;
                    $this->writeJson('assignments.json', $assignments);
                    return $this->redirectConfig('Référentiel associé à l’espace', 'config/assign');

                case 'saveResourceLink':
                    $pageId = $this->slug($this->getInput('competencesPageId'));
                    $selectedItems = $this->normalizeArray($_POST['competencesResourceItems'] ?? []);
                    if (!empty($pageId)) {
                        $assignments['courses'][$courseId]['resources'][$pageId] = [
                            'pageId' => $pageId,
                            'title' => $this->getData(['page', $pageId, 'title']) ?? $pageId,
                            'items' => $selectedItems,
                            'threshold' => (int) ($this->getInput('competencesResourceThreshold') ?: $settings['default_threshold'] ?? 70),
                            'mode' => $this->getInput('competencesResourceMode') ?: 'manuel',
                        ];
                        $this->writeJson('assignments.json', $assignments);
                    }
                    return $this->redirectConfig('Ressource liée aux compétences', 'config/assign');

                case 'deleteResourceLink':
                    $pageId = $this->slug($this->getInput('competencesPageId'));
                    unset($assignments['courses'][$courseId]['resources'][$pageId]);
                    $this->writeJson('assignments.json', $assignments);
                    return $this->redirectConfig('Liaison supprimée', 'config/assign');

                case 'saveManualValidation':
                    $studentId = $this->slug($this->getInput('competencesStudentId'));
                    $itemId = $this->slug($this->getInput('competencesItemId'));
                    $status = $this->getInput('competencesStatus') ?: 'non_acquis';
                    $validations['courses'][$courseId][$studentId][$itemId] = [
                        'status' => $status,
                        'source' => 'manuelle',
                        'score' => (int) ($this->getInput('competencesScore') ?: 0),
                        'date' => date('Y-m-d H:i:s'),
                        'resource' => trim((string) $this->getInput('competencesEvidence')),
                    ];
                    $this->writeJson('validations.json', $validations);
                    return $this->redirectConfig('Validation enregistrée', 'config/validate');
            }
        }

        $assignedRefIds = $assignments['courses'][$courseId]['referentiels'] ?? [];
        $selectedItems = $assignments['courses'][$courseId]['selected_items'] ?? [];
        $assignedItems = $this->flattenItemsFromReferentiels($refs, $assignedRefIds);
        $pages = $this->getData(['page']) ?? [];
        $courseUsers = $this->getData(['enrolment', $courseId]) ?? [];
        $studentOptions = [];
        foreach ($courseUsers as $studentId => $v) {
            $studentOptions[$studentId] = trim(($this->getData(['user', $studentId, 'firstname']) ?? '') . ' ' . ($this->getData(['user', $studentId, 'lastname']) ?? '')) ?: $studentId;
        }

        self::$viewData = [
            'action' => $action,
            'targetId' => $targetId,
            'courseId' => $courseId,
            'refs' => $refs['items'] ?? [],
            'settings' => $settings,
            'assignments' => $assignments['courses'][$courseId] ?? ['referentiels' => [], 'selected_items' => [], 'resources' => []],
            'assignedItems' => $assignedItems,
            'selectedItems' => $selectedItems,
            'pages' => $pages,
            'students' => $studentOptions,
            'validations' => $validations['courses'][$courseId] ?? [],
            'currentRef' => ($targetId && isset($refs['items'][$targetId])) ? $refs['items'][$targetId] : null,
        ];

        $this->addOutput([
            'title' => 'Compétences',
            'view' => 'config'
        ]);
    }

    private function redirectConfig(string $message, string $suffix = 'config')
    {
        $this->addOutput([
            'redirect' => helper::baseUrl() . $this->getUrl(0) . '/' . ltrim($suffix, '/'),
            'notification' => helper::translate($message),
            'state' => true,
        ]);
    }

    private function ensureStorage(): void
    {
        if (!is_dir($this->storagePath)) {
            @mkdir($this->storagePath, 0755, true);
        }
        $defaults = [
            'referentiels.json' => ['items' => []],
            'assignments.json' => ['courses' => []],
            'validations.json' => ['courses' => []],
            'settings.json' => ['validation_rule' => 'all', 'default_threshold' => 70, 'badge_label' => 'Badge de compétence'],
        ];
        foreach ($defaults as $file => $content) {
            $path = $this->storagePath . '/' . $file;
            if (!file_exists($path)) {
                file_put_contents($path, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }
    }

    private function readJson(string $file): array
    {
        $path = $this->storagePath . '/' . $file;
        if (!file_exists($path)) {
            return [];
        }
        $content = json_decode((string) file_get_contents($path), true);
        return is_array($content) ? $content : [];
    }

    private function writeJson(string $file, array $data): bool
    {
        $path = $this->storagePath . '/' . $file;
        return false !== file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function slug(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9_-]+/u', '-', $value);
        return trim((string) $value, '-') ?: uniqid('id_');
    }

    private function normalizeArray($values): array
    {
        $out = [];
        foreach ((array) $values as $value) {
            $value = $this->slug((string) $value);
            if ($value !== '') {
                $out[] = $value;
            }
        }
        return array_values(array_unique($out));
    }

    private function resolveReferentiels(array $refs, array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            if (isset($refs['items'][$id])) {
                $out[$id] = $refs['items'][$id];
            }
        }
        return $out;
    }

    private function flattenItemsFromReferentiels(array $refs, array $refIds): array
    {
        $items = [];
        foreach ($refIds as $refId) {
            if (!isset($refs['items'][$refId])) {
                continue;
            }
            $ref = $refs['items'][$refId];
            foreach (($ref['blocs'] ?? []) as $bloc) {
                foreach (($bloc['competences'] ?? []) as $competence) {
                    foreach (($competence['items'] ?? []) as $item) {
                        $items[$item['id']] = [
                            'id' => $item['id'],
                            'libelle' => $item['libelle'] ?? $item['id'],
                            'seuil' => (int) ($item['seuil'] ?? 0),
                            'referentiel' => $ref['nom'] ?? $refId,
                            'bloc' => $bloc['titre'] ?? '',
                            'competence' => $competence['nom'] ?? '',
                        ];
                    }
                }
            }
        }
        return $items;
    }

    private function computeProgress(array $items, array $validations): array
    {
        $total = count($items);
        $acquis = 0;
        $encours = 0;
        foreach ($items as $item) {
            $status = $validations[$item['id']]['status'] ?? 'non_acquis';
            if ($status === 'acquis') {
                $acquis++;
            } elseif ($status === 'en_cours') {
                $encours++;
            }
        }
        $percent = $total > 0 ? (int) round(($acquis / $total) * 100) : 0;
        return [
            'total' => $total,
            'acquis' => $acquis,
            'encours' => $encours,
            'non_acquis' => max(0, $total - $acquis - $encours),
            'percent' => $percent,
        ];
    }

    public static function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
