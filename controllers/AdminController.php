<?php

/**
 * Contrôleur de la partie administration.
 */
class AdminController
{
    /**
     * Affiche la page d'administration (tableau de monitoring des articles).
     */
    public function showAdmin(): void
    {
        // Vérifie que l'utilisateur est connecté
        $this->checkIfUserIsConnected();

        // Récupère les paramètres de tri (colonne et ordre)
        // colonnes possibles : title, views, comments, date
        // ordres possibles : asc, desc
        $currentSort  = Utils::request('sort', 'date');   // tri par date par défaut
        $currentOrder = Utils::request('order', 'desc');  // ordre décroissant par défaut

        // Récupère tous les articles
        $articleManager = new ArticleManager();
        $articles = $articleManager->getAllArticles();

        // Prépare le manager des commentaires pour compter les commentaires par article
        $commentManager = new CommentManager();

        // Ajoute à chaque article son nombre de commentaires
        foreach ($articles as $article) {
            $count = $commentManager->getCommentsCountByArticleId($article->getId());
            $article->setCommentsCount($count);
        }

        // Trie les articles selon la colonne et l'ordre choisis
        usort($articles, function ($a, $b) use ($currentSort, $currentOrder) {

            switch ($currentSort) {
                case 'title':
                    $valueA = $a->getTitle();
                    $valueB = $b->getTitle();
                    break;

                case 'views':
                    $valueA = $a->getViews();
                    $valueB = $b->getViews();
                    break;

                case 'comments':
                    $valueA = $a->getCommentsCount();
                    $valueB = $b->getCommentsCount();
                    break;

                case 'date':
                default:
                    $valueA = $a->getDateCreation()->getTimestamp();
                    $valueB = $b->getDateCreation()->getTimestamp();
                    break;
            }

            // Tri ascendant ou descendant
            if ($currentOrder === 'asc') {
                return $valueA <=> $valueB;
            } else {
                return $valueB <=> $valueA;
            }
        });

        // Détermine le prochain ordre de tri pour chaque colonne (pour les liens du tableau)
        $nextOrderForTitle    = ($currentSort === 'title'    && $currentOrder === 'asc') ? 'desc' : 'asc';
        $nextOrderForViews    = ($currentSort === 'views'    && $currentOrder === 'asc') ? 'desc' : 'asc';
        $nextOrderForComments = ($currentSort === 'comments' && $currentOrder === 'asc') ? 'desc' : 'asc';
        $nextOrderForDate     = ($currentSort === 'date'     && $currentOrder === 'asc') ? 'desc' : 'asc';

        // Affiche la vue d'administration avec toutes les données nécessaires
        $view = new View("Administration");
        $view->render("admin", [
            'articles'             => $articles,
            'currentSort'          => $currentSort,
            'currentOrder'         => $currentOrder,
            'nextOrderForTitle'    => $nextOrderForTitle,
            'nextOrderForViews'    => $nextOrderForViews,
            'nextOrderForComments' => $nextOrderForComments,
            'nextOrderForDate'     => $nextOrderForDate,
        ]);
    }

    /**
     * Vérifie que l'utilisateur est connecté, sinon redirige vers la connexion.
     */
    private function checkIfUserIsConnected(): void
    {
        if (!isset($_SESSION['user'])) {
            Utils::redirect("connectionForm");
        }
    }

    /**
     * Affiche le formulaire de connexion.
     */
    public function displayConnectionForm(): void
    {
        $view = new View("Connexion");
        $view->render("connectionForm");
    }

    /**
     * Traite la connexion de l'utilisateur.
     */
    public function connectUser(): void
    {
        $login    = Utils::request("login");
        $password = Utils::request("password");

        if (empty($login) || empty($password)) {
            throw new Exception("Tous les champs sont obligatoires. 1");
        }

        $userManager = new UserManager();
        $user = $userManager->getUserByLogin($login);

        if (!$user) {
            throw new Exception("L'utilisateur demandé n'existe pas.");
        }

        if (!password_verify($password, $user->getPassword())) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            throw new Exception("Le mot de passe est incorrect : $hash");
        }

        // Connexion réussie
        $_SESSION['user']   = $user;
        $_SESSION['idUser'] = $user->getId();

        Utils::redirect("admin");
    }

    /**
     * Déconnecte l'utilisateur.
     */
    public function disconnectUser(): void
    {
        unset($_SESSION['user']);
        Utils::redirect("home");
    }

    /**
     * Affiche le formulaire d'ajout / modification d'un article.
     */
    public function showUpdateArticleForm(): void
    {
        $this->checkIfUserIsConnected();

        $id = Utils::request("id", -1);

        $articleManager = new ArticleManager();
        $article = $articleManager->getArticleById($id);

        // Si l'article n'existe pas, on en crée un vide
        if (!$article) {
            $article = new Article();
        }

        $view = new View("Edition d'un article");
        $view->render("updateArticleForm", [
            'article' => $article,
        ]);
    }

    /**
     * Ajoute ou modifie un article.
     * Si l'id vaut -1, l'article est ajouté, sinon il est mis à jour.
     */
    public function updateArticle(): void
    {
        $this->checkIfUserIsConnected();

        $id      = Utils::request("id", -1);
        $title   = Utils::request("title");
        $content = Utils::request("content");

        if (empty($title) || empty($content)) {
            throw new Exception("Tous les champs sont obligatoires. 2");
        }

        $article = new Article([
            'id'      => $id,
            'title'   => $title,
            'content' => $content,
            'id_user' => $_SESSION['idUser'],
        ]);

        $articleManager = new ArticleManager();
        $articleManager->addOrUpdateArticle($article);

        Utils::redirect("admin");
    }

    /**
     * Supprime un article.
     */
    public function deleteArticle(): void
    {
        $this->checkIfUserIsConnected();

        $id = Utils::request("id", -1);

        $articleManager = new ArticleManager();
        $articleManager->deleteArticle($id);

        Utils::redirect("admin");
    }

    /**
     * Affiche la page de gestion des commentaires pour un article.
     */
    public function manageComments(): void
    {
        $this->checkIfUserIsConnected();

        $idArticle = Utils::request("id");

        $articleManager  = new ArticleManager();
        $commentManager  = new CommentManager();

        $article  = $articleManager->getArticleById($idArticle);
        $comments = $commentManager->getCommentsByArticleId($idArticle);

        $view = new View("Gestion des commentaires");
        $view->render("adminComments", [
            'article'  => $article,
            'comments' => $comments,
        ]);
    }

    /**
     * Supprime un commentaire puis revient sur la page de gestion des commentaires.
     */
    public function deleteComment(): void
    {
        $this->checkIfUserIsConnected();

        $idComment = Utils::request("id");
        $idArticle = Utils::request("id_article");

        $commentManager = new CommentManager();
        $commentManager->deleteComment($idComment);

        Utils::redirect("manageComments&id=" . $idArticle);
    }
}
