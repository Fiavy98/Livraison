<?php foreach ($colonnesTri as $cleTri => $libelleTri): ?>
    <?php
    $triActif = isset($listeQuery) && $tri === $cleTri;
    $directionTri = $triActif ? ($ordre === 'asc' ? 'ascending' : 'descending') : 'none';
    $lienTri = isset($listeQuery) ? $currentPath . '?' . http_build_query(array_merge(
        $listeQuery, ['tri' => $cleTri, 'ordre' => $triActif && $ordre === 'asc' ? 'desc' : 'asc']
    )) : '';
    ?>
    <th scope="col" <?= isset($listeQuery) ? 'aria-sort="' . $directionTri . '"' : '' ?>>
        <?php if (isset($listeQuery)): ?>
            <a href="<?= $e($lienTri) ?>" class="sort-link">
                <?= $e($t($libelleTri)) ?>
                <span aria-hidden="true"><?= $triActif ? ($ordre === 'asc' ? '↑' : '↓') : '↕' ?></span>
            </a>
        <?php else: ?>
            <?= $e($t($libelleTri)) ?>
        <?php endif; ?>
    </th>
<?php endforeach; ?>
