<?php $vd = competences::$viewData; ?>
<div class="comp-hero">
    <div>
        <h2><?php echo competences::h($vd['courseTitle'] ?? 'Compétences'); ?></h2>
        <p>Suivi des compétences travaillées dans l’espace <strong><?php echo competences::h($vd['courseId'] ?? ''); ?></strong>.</p>
    </div>
    <?php if (!empty($vd['isTeacher'])): ?>
        <a class="button" href="<?php echo helper::baseUrl() . $this->getUrl(0); ?>/config">Configurer le module</a>
    <?php endif; ?>
</div>

<div class="comp-kpi-grid front">
    <div class="comp-kpi"><strong><?php echo (int) ($vd['progress']['percent'] ?? 0); ?>%</strong><span>Validation globale</span></div>
    <div class="comp-kpi"><strong><?php echo (int) ($vd['progress']['acquis'] ?? 0); ?></strong><span>Items validés</span></div>
    <div class="comp-kpi"><strong><?php echo (int) ($vd['progress']['encours'] ?? 0); ?></strong><span>En cours</span></div>
    <div class="comp-kpi"><strong><?php echo (int) ($vd['progress']['non_acquis'] ?? 0); ?></strong><span>À travailler</span></div>
</div>

<div class="row">
    <div class="col7">
        <div class="block">
            <h3>Mes items</h3>
            <?php if (empty($vd['items'])): ?>
                <p class="comp-muted">Aucun item n’est encore associé à cet espace.</p>
            <?php else: ?>
                <ul class="comp-items">
                    <?php foreach (($vd['items'] ?? []) as $item): ?>
                        <?php $row = $vd['userValidations'][$item['id']] ?? ['status' => 'non_acquis']; ?>
                        <li>
                            <div>
                                <strong><?php echo competences::h($item['libelle']); ?></strong>
                                <div class="comp-muted"><?php echo competences::h($item['bloc'] . ' — ' . $item['competence']); ?></div>
                            </div>
                            <div class="comp-badges">
                                <span class="comp-pill status-<?php echo competences::h($row['status'] ?? 'non_acquis'); ?>"><?php echo competences::h(str_replace('_', ' ', $row['status'] ?? 'non acquis')); ?></span>
                                <span class="comp-pill neutral">Seuil <?php echo (int) ($item['seuil'] ?? 0); ?>%</span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="block">
            <h3>Ressources liées</h3>
            <?php if (empty($vd['resources'])): ?>
                <p class="comp-muted">Aucune ressource n’a encore été liée aux compétences.</p>
            <?php else: ?>
                <?php foreach (($vd['resources'] ?? []) as $resource): ?>
                    <div class="comp-ref-card compact">
                        <div>
                            <strong><?php echo competences::h($resource['title'] ?? $resource['pageId']); ?></strong>
                            <div class="comp-muted"><?php echo competences::h($resource['mode'] ?? 'manuel'); ?> — seuil <?php echo (int) ($resource['threshold'] ?? 0); ?>%</div>
                        </div>
                        <div class="comp-muted"><?php echo count($resource['items'] ?? []); ?> item(s)</div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="col5">
        <div class="block">
            <h3>Référentiels actifs</h3>
            <?php if (empty($vd['assignedRefs'])): ?>
                <p class="comp-muted">Aucun référentiel associé.</p>
            <?php else: ?>
                <?php foreach (($vd['assignedRefs'] ?? []) as $ref): ?>
                    <div class="comp-student-box">
                        <strong><?php echo competences::h($ref['nom'] ?? ''); ?></strong>
                        <div class="comp-muted"><?php echo competences::h($ref['code'] ?? ''); ?></div>
                        <p><?php echo nl2br(competences::h($ref['description'] ?? '')); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($vd['isTeacher'])): ?>
        <div class="block">
            <h3>Vue enseignant</h3>
            <?php if (empty($vd['teacherRows'])): ?>
                <p class="comp-muted">Aucun apprenant inscrit dans cet espace.</p>
            <?php else: ?>
                <?php foreach (($vd['teacherRows'] ?? []) as $student): ?>
                    <div class="comp-student-box">
                        <strong><?php echo competences::h($student['name']); ?></strong>
                        <div class="comp-progress"><span style="width:<?php echo (int) ($student['progress']['percent'] ?? 0); ?>%"></span></div>
                        <div class="comp-muted"><?php echo (int) ($student['progress']['acquis'] ?? 0); ?> / <?php echo (int) ($student['progress']['total'] ?? 0); ?> item(s) validés</div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
