<?php

/**
 * Vue de gestion des commentaires d'un article.
 *
 * Données fournies par AdminController::manageComments() :
 *  - $article  : l'article sélectionné
 *  - $comments : liste des commentaires liés à cet article
 */

?>

<article class="gestionCommentaire">

    <h2>Gestion des commentaires</h2>

    <h3><?= Utils::format($article->getTitle()) ?></h3>
    <span class="quotation">«</span>
    <p><?= Utils::format($article->getContent()) ?></p>

    <div class="footer">
        <span class="info">
            Publié le <?= Utils::convertDateToFrenchFormat($article->getDateCreation()) ?>
        </span>

        <?php if ($article->getDateUpdate() != null) { ?>
            <span class="info">
                Modifié le <?= Utils::convertDateToFrenchFormat($article->getDateUpdate()) ?>
            </span>
        <?php } ?>
    </div>
</article>

<div class="comments">
    <h2 class="commentsTitle">Commentaires</h2>

    <?php if (empty($comments)) { ?>

        <p class="info">Aucun commentaire pour cet article.</p>

    <?php } else { ?>

        <ul>
            <?php foreach ($comments as $comment) { ?>
                <li>
                    <div class="smiley">☻</div>

                    <div class="detailComment">
                        <h3 class="info">
                            Le <?= Utils::convertDateToFrenchFormat($comment->getDateCreation()) ?>,
                            <?= Utils::format($comment->getPseudo()) ?> a écrit :
                        </h3>

                        <p class="content">
                            <?= Utils::format($comment->getContent()) ?>
                        </p>

                        <a class="submit"
                            href="index.php?action=deleteComment&id=<?= $comment->getId() ?>&id_article=<?= $article->getId() ?>"
                            <?= Utils::askConfirmation("Êtes-vous sûr de vouloir supprimer ce commentaire ?") ?>>
                            Supprimer
                        </a>
                    </div>
                </li>
            <?php } ?>
        </ul>

    <?php } ?>
</div>

<a class="submit" href="index.php?action=admin">Retour à l'administration</a>