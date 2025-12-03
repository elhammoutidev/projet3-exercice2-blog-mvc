<?php

/** 
 * Affichage de la partie admin : tableau de monitoring des articles
 * - Titre
 * - Nombre de vues
 * - Nombre de commentaires
 * - Date de publication
 * - Actions (modifier / supprimer)
 *
 * Les variables suivantes sont fournies par le contrôleur :
 * - $articles
 * - $currentSort
 * - $currentOrder
 */

// On NE redéfinit plus $currentSort / $currentOrder ici : 
// ils sont déjà calculés dans AdminController::showAdmin()
// $currentSort = Utils::request('sort', 'title'); // par défaut : tri par titre
// $currentOrder = Utils::request('order', 'asc'); // par défaut : ordre croissant

// Pour chaque colonne, on calcule le prochain order (asc/desc) quand on clique
$nextOrderForTitle = ($currentSort === 'title' && $currentOrder === 'asc') ? 'desc' : 'asc';
$nextOrderForViews = ($currentSort === 'views' && $currentOrder === 'asc') ? 'desc' : 'asc';
$nextOrderForComments = ($currentSort === 'comments' && $currentOrder === 'asc') ? 'desc' : 'asc';
$nextOrderForDate = ($currentSort === 'date' && $currentOrder === 'asc') ? 'desc' : 'asc';
?>

<h2>Monitoring des articles</h2>

<table class="monitoring">
    <thead>
        <th>
            <a href="index.php?action=admin&sort=title&order=<?= $nextOrderForTitle ?>">
                Titre
                <?php if ($currentSort === 'title') { ?>
                    <?= $currentOrder === 'asc' ? '↑' : '↓' ?>
                <?php } ?>
            </a>
        </th>

        <th>
            <a href="index.php?action=admin&sort=views&order=<?= $nextOrderForViews ?>">
                Vues
                <?php if ($currentSort === 'views') { ?>
                    <?= $currentOrder === 'asc' ? '↑' : '↓' ?>
                <?php } ?>
            </a>
        </th>

        <th>
            <a href="index.php?action=admin&sort=comments&order=<?= $nextOrderForComments ?>">
                Commentaires
                <?php if ($currentSort === 'comments') { ?>
                    <?= $currentOrder === 'asc' ? '↑' : '↓' ?>
                <?php } ?>
            </a>
        </th>

        <th>
            <a href="index.php?action=admin&sort=date&order=<?= $nextOrderForDate ?>">
                Date
                <?php if ($currentSort === 'date') { ?>
                    <?= $currentOrder === 'asc' ? '↑' : '↓' ?>
                <?php } ?>
            </a>
        </th>

    </thead>

    <tbody>
        <?php foreach ($articles as $article) { ?>
            <tr>
                <td><?= $article->getTitle() ?></td>
                <!-- Nombre de vues (colonne "views" de la BDD, getter à prévoir dans Article) -->
                <td><?= $article->getViews() ?></td>
                <td><?= $article->getCommentsCount() ?></td>
                <!-- Date de publication, formatée en français -->
                <td><?= ucfirst(Utils::convertDateToFrenchFormat($article->getDateCreation())) ?></td>
                <td class="admin-actions">
                    <a class="submit" href="index.php?action=showUpdateArticleForm&id=<?= $article->getId() ?>">Modifier</a>
                    <a class="submit"
                        href="index.php?action=deleteArticle&id=<?= $article->getId() ?>"
                        <?= Utils::askConfirmation("Êtes-vous sûr de vouloir supprimer cet article ?") ?>>
                        Supprimer
                    </a>
                    <a class="submit" href="index.php?action=manageComments&id=<?= $article->getId() ?>">
                        Gérer les commentaires
                    </a>
                </td>

            </tr>
        <?php } ?>
    </tbody>
</table>

<a class="submit" href="index.php?action=showUpdateArticleForm">Ajouter un article</a>