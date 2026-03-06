<?php
$vd = competences::$viewData;
$action = $vd['action'] ?? 'dashboard';
$refs = $vd['refs'] ?? [];
$settings = $vd['settings'] ?? [];
$currentRef = $vd['currentRef'] ?? null;
$base = helper::baseUrl() . $this->getUrl(0);

$renderTree = function($ref) {
    $html = '';
    foreach (($ref['blocs'] ?? []) as $bloc) {
        $html .= '<div class="comp-card comp-level-bloc">';
        $html .= '<div class="comp-card-head"><strong>' . competences::h($bloc['titre'] ?? '') . '</strong><span class="comp-code">' . competences::h($bloc['code'] ?? '') . '</span></div>';
        foreach (($bloc['competences'] ?? []) as $competence) {
            $html .= '<div class="comp-card comp-level-competence">';
            $html .= '<div class="comp-card-head"><span>' . competences::h($competence['nom'] ?? '') . '</span></div>';
            if (!empty($competence['description'])) {
                $html .= '<p class="comp-muted">' . nl2br(competences::h($competence['description'])) . '</p>';
            }
            if (!empty($competence['items'])) {
                $html .= '<ul class="comp-items">';
                foreach ($competence['items'] as $item) {
                    $html .= '<li><span>' . competences::h($item['libelle'] ?? '') . '</span><em>Seuil ' . (int) ($item['seuil'] ?? 0) . '%</em></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
    }
    return $html ?: '<p class="comp-muted">Aucun bloc pour le moment.</p>';
};
?>
<div class="row">
    <div class="col2">
        <?php echo template::button('competencesBack', [
            'class' => 'buttonGrey',
            'href' => helper::baseUrl() . 'page/edit/' . $this->getUrl(0),
            'value' => template::ico('left')
        ]); ?>
    </div>
    <div class="col10">
        <div class="comp-nav">
            <a href="<?php echo $base; ?>/config">Tableau de bord</a>
            <a href="<?php echo $base; ?>/config/settings">Paramètres</a>
            <a href="<?php echo $base; ?>/config/refs">Référentiels</a>
            <a href="<?php echo $base; ?>/config/assign">Association à l’espace</a>
            <a href="<?php echo $base; ?>/config/validate">Validation manuelle</a>
        </div>
    </div>
</div>

<?php if ($action === 'settings'): ?>
<?php echo template::formOpen('competencesSettings'); ?>
<input type="hidden" name="competencesAction" value="saveSettings">
<div class="block">
    <h4>Configuration avancée</h4>
    <div class="row">
        <div class="col4">
            <?php echo template::select('competencesValidationRule', [
                'all' => 'Tous les items doivent être validés',
                'majority' => 'Majorité des items',
                'custom' => 'Validation manuelle privilégiée'
            ], [
                'label' => 'Règle de validation',
                'selected' => $settings['validation_rule'] ?? 'all'
            ]); ?>
        </div>
        <div class="col4">
            <?php echo template::text('competencesDefaultThreshold', [
                'label' => 'Seuil par défaut (%)',
                'value' => $settings['default_threshold'] ?? 70
            ]); ?>
        </div>
        <div class="col4">
            <?php echo template::text('competencesBadgeLabel', [
                'label' => 'Libellé du badge',
                'value' => $settings['badge_label'] ?? ''
            ]); ?>
        </div>
    </div>
    <div class="row">
        <div class="col12 rightAlign"><?php echo template::submit('competencesSettingsSubmit'); ?></div>
    </div>
</div>
<?php echo template::formClose(); ?>

<?php elseif ($action === 'refs'): ?>
<div class="block">
    <div class="comp-headline">
        <h4>Référentiels disponibles</h4>
        <a class="button" href="<?php echo $base; ?>/config/editRef/new">Créer un référentiel</a>
    </div>
    <?php if (empty($refs)): ?>
        <p class="comp-muted">Aucun référentiel enregistré.</p>
    <?php else: ?>
        <?php foreach ($refs as $ref): ?>
            <div class="comp-ref-card">
                <div>
                    <strong><?php echo competences::h($ref['nom'] ?? ''); ?></strong>
                    <div class="comp-muted"><?php echo competences::h($ref['code'] ?? ''); ?></div>
                    <p><?php echo nl2br(competences::h($ref['description'] ?? '')); ?></p>
                </div>
                <div class="comp-actions-inline">
                    <a class="buttonGrey" href="<?php echo $base; ?>/config/editRef/<?php echo competences::h($ref['id']); ?>">Ouvrir</a>
                    <?php echo template::formOpen('deleteRef' . $ref['id']); ?>
                    <input type="hidden" name="competencesAction" value="deleteReferentiel">
                    <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
                    <button class="buttonRed" type="submit">Supprimer</button>
                    <?php echo template::formClose(); ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php elseif ($action === 'editRef'): ?>
<?php
$isNew = ($vd['targetId'] ?? '') === 'new' || !$currentRef;
$ref = $currentRef ?: ['id' => '', 'nom' => '', 'code' => '', 'description' => '', 'blocs' => []];
?>
<?php echo template::formOpen('competencesRef'); ?>
<input type="hidden" name="competencesAction" value="saveReferentiel">
<input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
<div class="block">
    <h4><?php echo $isNew ? 'Nouveau référentiel' : 'Éditer le référentiel'; ?></h4>
    <div class="row">
        <div class="col5"><?php echo template::text('competencesRefNom', ['label' => 'Nom', 'value' => $ref['nom']]); ?></div>
        <div class="col3"><?php echo template::text('competencesRefCode', ['label' => 'Code', 'value' => $ref['code']]); ?></div>
        <div class="col4"></div>
    </div>
    <div class="row">
        <div class="col12"><?php echo template::textarea('competencesRefDescription', ['label' => 'Description', 'value' => $ref['description']]); ?></div>
    </div>
    <div class="row"><div class="col12 rightAlign"><?php echo template::submit('competencesRefSubmit'); ?></div></div>
</div>
<?php echo template::formClose(); ?>

<?php if (!$isNew): ?>
<div class="row">
    <div class="col4">
        <?php echo template::formOpen('blocForm'); ?>
        <input type="hidden" name="competencesAction" value="saveBloc">
        <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
        <div class="block">
            <h4>Ajouter un bloc</h4>
            <?php echo template::text('competencesBlocTitre', ['label' => 'Titre']); ?>
            <?php echo template::text('competencesBlocCode', ['label' => 'Code']); ?>
            <div class="rightAlign"><?php echo template::submit('blocSubmit'); ?></div>
        </div>
        <?php echo template::formClose(); ?>

        <?php foreach (($ref['blocs'] ?? []) as $bloc): ?>
        <?php echo template::formOpen('deleteBloc' . $bloc['id']); ?>
        <input type="hidden" name="competencesAction" value="deleteBloc">
        <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
        <input type="hidden" name="competencesBlocId" value="<?php echo competences::h($bloc['id']); ?>">
        <div class="comp-mini-card">
            <strong><?php echo competences::h($bloc['titre'] ?? ''); ?></strong>
            <span class="comp-code"><?php echo competences::h($bloc['code'] ?? ''); ?></span>
            <button class="buttonRed" type="submit">Supprimer</button>
        </div>
        <?php echo template::formClose(); ?>
        <?php endforeach; ?>
    </div>
    <div class="col4">
        <?php echo template::formOpen('competenceForm'); ?>
        <input type="hidden" name="competencesAction" value="saveCompetence">
        <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
        <div class="block">
            <h4>Ajouter une compétence</h4>
            <?php echo template::select('competencesBlocId', array_column($ref['blocs'] ?? [], 'titre', 'id'), ['label' => 'Bloc']); ?>
            <?php echo template::text('competencesCompetenceNom', ['label' => 'Nom']); ?>
            <?php echo template::textarea('competencesCompetenceDescription', ['label' => 'Description']); ?>
            <div class="rightAlign"><?php echo template::submit('competenceSubmit'); ?></div>
        </div>
        <?php echo template::formClose(); ?>
        <?php foreach (($ref['blocs'] ?? []) as $bloc): ?>
            <?php foreach (($bloc['competences'] ?? []) as $competence): ?>
                <?php echo template::formOpen('deleteComp' . $competence['id']); ?>
                <input type="hidden" name="competencesAction" value="deleteCompetence">
                <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
                <input type="hidden" name="competencesBlocId" value="<?php echo competences::h($bloc['id']); ?>">
                <input type="hidden" name="competencesCompetenceId" value="<?php echo competences::h($competence['id']); ?>">
                <div class="comp-mini-card">
                    <strong><?php echo competences::h($competence['nom'] ?? ''); ?></strong>
                    <span class="comp-muted"><?php echo competences::h($bloc['titre'] ?? ''); ?></span>
                    <button class="buttonRed" type="submit">Supprimer</button>
                </div>
                <?php echo template::formClose(); ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <div class="col4">
        <?php echo template::formOpen('itemForm'); ?>
        <input type="hidden" name="competencesAction" value="saveItem">
        <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
        <div class="block">
            <h4>Ajouter un item</h4>
            <?php
            $options = [];
            foreach (($ref['blocs'] ?? []) as $bloc) {
                foreach (($bloc['competences'] ?? []) as $competence) {
                    $options[$bloc['id'] . '||' . $competence['id']] = ($bloc['titre'] ?? '') . ' — ' . ($competence['nom'] ?? '');
                }
            }
            echo template::select('competencesCompetenceLink', $options, ['label' => 'Compétence']);
            ?>
            <?php echo template::text('competencesItemLibelle', ['label' => 'Libellé']); ?>
            <?php echo template::text('competencesItemSeuil', ['label' => 'Seuil (%)', 'value' => $settings['default_threshold'] ?? 70]); ?>
            <div class="rightAlign"><button class="button" type="submit" onclick="var v=document.getElementById('competencesCompetenceLink').value.split('||');document.getElementById('competencesBlocIdHidden').value=v[0];document.getElementById('competencesCompetenceIdHidden').value=v[1];">Enregistrer</button></div>
            <input type="hidden" id="competencesBlocIdHidden" name="competencesBlocId" value="">
            <input type="hidden" id="competencesCompetenceIdHidden" name="competencesCompetenceId" value="">
        </div>
        <?php echo template::formClose(); ?>
        <?php foreach (($ref['blocs'] ?? []) as $bloc): ?>
            <?php foreach (($bloc['competences'] ?? []) as $competence): ?>
                <?php foreach (($competence['items'] ?? []) as $item): ?>
                    <?php echo template::formOpen('deleteItem' . $item['id']); ?>
                    <input type="hidden" name="competencesAction" value="deleteItem">
                    <input type="hidden" name="competencesRefId" value="<?php echo competences::h($ref['id']); ?>">
                    <input type="hidden" name="competencesBlocId" value="<?php echo competences::h($bloc['id']); ?>">
                    <input type="hidden" name="competencesCompetenceId" value="<?php echo competences::h($competence['id']); ?>">
                    <input type="hidden" name="competencesItemId" value="<?php echo competences::h($item['id']); ?>">
                    <div class="comp-mini-card">
                        <strong><?php echo competences::h($item['libelle'] ?? ''); ?></strong>
                        <span class="comp-muted"><?php echo (int) ($item['seuil'] ?? 0); ?>%</span>
                        <button class="buttonRed" type="submit">Supprimer</button>
                    </div>
                    <?php echo template::formClose(); ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</div>
<div class="block">
    <h4>Arborescence actuelle</h4>
    <?php echo $renderTree($ref); ?>
</div>
<?php endif; ?>

<?php elseif ($action === 'assign'): ?>
<div class="row">
    <div class="col6">
        <?php echo template::formOpen('assignRefForm'); ?>
        <input type="hidden" name="competencesAction" value="saveAssignment">
        <div class="block">
            <h4>Associer les référentiels à l’espace</h4>
            <p class="comp-muted">Espace courant : <?php echo competences::h($vd['courseId']); ?></p>
            <?php foreach ($refs as $ref): ?>
                <label class="comp-checkline">
                    <input type="checkbox" name="competencesRefs[]" value="<?php echo competences::h($ref['id']); ?>" <?php echo in_array($ref['id'], $vd['assignments']['referentiels'] ?? [], true) ? 'checked' : ''; ?>>
                    <span><?php echo competences::h($ref['nom']); ?></span>
                    <em><?php echo competences::h($ref['code'] ?? ''); ?></em>
                </label>
            <?php endforeach; ?>
            <hr>
            <h5>Items réellement travaillés dans cet espace</h5>
            <?php foreach (($vd['assignedItems'] ?? []) as $item): ?>
                <label class="comp-checkline">
                    <input type="checkbox" name="competencesItems[]" value="<?php echo competences::h($item['id']); ?>" <?php echo in_array($item['id'], $vd['selectedItems'] ?? [], true) ? 'checked' : ''; ?>>
                    <span><?php echo competences::h($item['libelle']); ?></span>
                    <em><?php echo competences::h($item['competence']); ?></em>
                </label>
            <?php endforeach; ?>
            <div class="rightAlign"><?php echo template::submit('assignRefSubmit'); ?></div>
        </div>
        <?php echo template::formClose(); ?>
    </div>
    <div class="col6">
        <?php echo template::formOpen('resourceLinkForm'); ?>
        <input type="hidden" name="competencesAction" value="saveResourceLink">
        <div class="block">
            <h4>Lier une ressource à des items</h4>
            <?php
            $pageOptions = [];
            foreach (($vd['pages'] ?? []) as $pageId => $page) {
                $pageOptions[$pageId] = $page['title'] ?? $pageId;
            }
            echo template::select('competencesPageId', $pageOptions, ['label' => 'Ressource / page']);
            ?>
            <?php echo template::select('competencesResourceMode', ['manuel' => 'Validation manuelle', 'automatique' => 'Automatique si note / seuil'], ['label' => 'Mode']); ?>
            <?php echo template::text('competencesResourceThreshold', ['label' => 'Seuil (%)', 'value' => $settings['default_threshold'] ?? 70]); ?>
            <div class="comp-scrollbox">
                <?php foreach (($vd['assignedItems'] ?? []) as $item): ?>
                    <label class="comp-checkline">
                        <input type="checkbox" name="competencesResourceItems[]" value="<?php echo competences::h($item['id']); ?>">
                        <span><?php echo competences::h($item['libelle']); ?></span>
                        <em><?php echo competences::h($item['competence']); ?></em>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="rightAlign"><?php echo template::submit('resourceLinkSubmit'); ?></div>
        </div>
        <?php echo template::formClose(); ?>

        <div class="block">
            <h4>Ressources déjà liées</h4>
            <?php if (empty($vd['assignments']['resources'])): ?>
                <p class="comp-muted">Aucune ressource liée.</p>
            <?php else: ?>
                <?php foreach (($vd['assignments']['resources'] ?? []) as $resource): ?>
                    <div class="comp-ref-card">
                        <div>
                            <strong><?php echo competences::h($resource['title'] ?? $resource['pageId']); ?></strong>
                            <div class="comp-muted"><?php echo competences::h($resource['mode'] ?? 'manuel'); ?> — seuil <?php echo (int) ($resource['threshold'] ?? 0); ?>%</div>
                            <p><?php echo count($resource['items'] ?? []); ?> item(s) liés.</p>
                        </div>
                        <div>
                            <?php echo template::formOpen('deleteLink' . ($resource['pageId'] ?? '')); ?>
                            <input type="hidden" name="competencesAction" value="deleteResourceLink">
                            <input type="hidden" name="competencesPageId" value="<?php echo competences::h($resource['pageId'] ?? ''); ?>">
                            <button class="buttonRed" type="submit">Supprimer</button>
                            <?php echo template::formClose(); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<div class="row">
    <div class="col7">
        <div class="block">
            <h4>Vue d’ensemble</h4>
            <div class="comp-kpi-grid">
                <div class="comp-kpi"><strong><?php echo count($refs); ?></strong><span>Référentiel(s)</span></div>
                <div class="comp-kpi"><strong><?php echo count($vd['assignments']['referentiels'] ?? []); ?></strong><span>Référentiel(s) associés</span></div>
                <div class="comp-kpi"><strong><?php echo count($vd['selectedItems'] ?? []); ?></strong><span>Item(s) ciblés</span></div>
                <div class="comp-kpi"><strong><?php echo count($vd['assignments']['resources'] ?? []); ?></strong><span>Ressource(s) liées</span></div>
            </div>
            <p class="comp-muted">Cet écran centralise la structure du référentiel, son association à un espace et la validation manuelle.</p>
        </div>
        <div class="block">
            <h4>Référentiels prêts</h4>
            <?php foreach ($refs as $ref): ?>
                <div class="comp-ref-card compact">
                    <div>
                        <strong><?php echo competences::h($ref['nom']); ?></strong>
                        <div class="comp-muted"><?php echo competences::h($ref['description'] ?? ''); ?></div>
                    </div>
                    <a class="buttonGrey" href="<?php echo $base; ?>/config/editRef/<?php echo competences::h($ref['id']); ?>">Éditer</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col5">
        <?php echo template::formOpen('manualValidationForm'); ?>
        <input type="hidden" name="competencesAction" value="saveManualValidation">
        <div class="block">
            <h4>Validation manuelle rapide</h4>
            <?php echo template::select('competencesStudentId', $vd['students'] ?? [], ['label' => 'Apprenant']); ?>
            <?php echo template::select('competencesItemId', array_column($vd['assignedItems'] ?? [], 'libelle', 'id'), ['label' => 'Item']); ?>
            <?php echo template::select('competencesStatus', ['acquis' => 'Validé', 'en_cours' => 'En cours', 'non_acquis' => 'Non acquis'], ['label' => 'Statut']); ?>
            <?php echo template::text('competencesScore', ['label' => 'Score (%)']); ?>
            <?php echo template::text('competencesEvidence', ['label' => 'Preuve / ressource']); ?>
            <div class="rightAlign"><?php echo template::submit('manualValidationSubmit'); ?></div>
        </div>
        <?php echo template::formClose(); ?>
        <div class="block">
            <h4>Progression enregistrée</h4>
            <?php if (empty($vd['validations'])): ?>
                <p class="comp-muted">Aucune validation enregistrée dans cet espace.</p>
            <?php else: ?>
                <?php foreach (($vd['validations'] ?? []) as $studentId => $studentValidations): ?>
                    <div class="comp-student-box">
                        <strong><?php echo competences::h(($vd['students'][$studentId] ?? $studentId)); ?></strong>
                        <ul class="comp-items slim">
                            <?php foreach ($studentValidations as $itemId => $row): ?>
                                <li><span><?php echo competences::h($itemId); ?></span><em><?php echo competences::h($row['status'] ?? ''); ?></em></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="moduleVersion">Version n° <?php echo $module::VERSION; ?></div>
