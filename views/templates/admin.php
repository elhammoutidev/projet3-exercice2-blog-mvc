<?php

/**
 * Vue admin : tableau de monitoring des articles.
 *
 * Variables fournies par AdminController::showAdmin() :
 * - $articles
 * - $currentSort
 * - $currentOrder
 * - $nextOrderForTitle
 * - $nextOrderForViews
 * - $nextOrderForComments
 * - $nextOrderForDate
 */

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
                <td><?= $article->getViews() ?></td>
                <td><?= $article->getCommentsCount() ?></td>
                <td><?= ucfirst(Utils::convertDateToFrenchFormat($article->getDateCreation())) ?></td>
                <td class="admin-actions">
                    <a class="submit"
                        href="index.php?action=showUpdateArticleForm&id=<?= $article->getId() ?>">
                        Modifier
                    </a>

                    <a class="submit"
                        href="index.php?action=deleteArticle&id=<?= $article->getId() ?>"
                        <?= Utils::askConfirmation("Êtes-vous sûr de vouloir supprimer cet article ?") ?>>
                        Supprimer
                    </a>

                    <a class="submit"
                        href="index.php?action=manageComments&id=<?= $article->getId() ?>">
                        Gérer les commentaires
                    </a>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>

<a class="submit" href="index.php?action=showUpdateArticleForm">Ajouter un article</a>