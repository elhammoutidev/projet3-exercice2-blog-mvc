<?php

/**
 * Contrôleur de la partie admin.
 */
class AdminController
{

    /**
     * Affiche la page d'administration.
     * @return void
     */
    public function showAdmin(): void
    {
        // On vérifie que l'utilisateur est connecté.
        $this->checkIfUserIsConnected();

        // AJOUT : on récupère le tri demandé dans l'URL (ou des valeurs par défaut)
        // sort = colonne (title, views, comments, date)
        // order = sens du tri (asc ou desc)
        $currentSort = Utils::request('sort', 'date');   // tri par date par défaut
        $currentOrder = Utils::request('order', 'desc'); // ordre décroissant par défaut

        // On récupère les articles.
        $articleManager = new ArticleManager();
        $articles = $articleManager->getAllArticles();

        // AJOUT : on prépare le CommentManager pour compter les commentaires par article
        $commentManager = new CommentManager();

        // AJOUT : pour chaque article, on calcule et stocke le nombre de commentaires
        foreach ($articles as $article) {
            $count = $commentManager->getCommentsCountByArticleId($article->getId());
            $article->setCommentsCount($count);
        }

        // AJOUT : TRI DES ARTICLES AVANT AFFICHAGE
        usort($articles, function ($a, $b) use ($currentSort, $currentOrder) {

            // On choisit la valeur à comparer selon la colonne demandée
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
                    // On compare les timestamps des dates de création
                    $valueA = $a->getDateCreation()->getTimestamp();
                    $valueB = $b->getDateCreation()->getTimestamp();
                    break;
            }

            // Tri croissant (asc) ou décroissant (desc)
            if ($currentOrder === 'asc') {
                return $valueA <=> $valueB;
            } else {
                return $valueB <=> $valueA;
            }
        });

        // On affiche la page d'administration (avec les articles déjà triés)
        $view = new View("Administration");
        $view->render("admin", [
            'articles'     => $articles,
            'currentSort'  => $currentSort,
            'currentOrder' => $currentOrder // AJOUT propre pour les flèches dans les colonnes
        ]);
    }

    /**
     * Vérifie que l'utilisateur est connecté.
     * @return void
     */
    private function checkIfUserIsConnected(): void
    {
        // On vérifie que l'utilisateur est connecté.
        if (!isset($_SESSION['user'])) {
            Utils::redirect("connectionForm");
        }
    }

    /**
     * Affichage du formulaire de connexion.
     * @return void
     */
    public function displayConnectionForm(): void
    {
        $view = new View("Connexion");
        $view->render("connectionForm");
    }

    /**
     * Connexion de l'utilisateur.
     * @return void
     */
    public function connectUser(): void
    {
        // On récupère les données du formulaire.
        $login = Utils::request("login");
        $password = Utils::request("password");

        // On vérifie que les données sont valides.
        if (empty($login) || empty($password)) {
            throw new Exception("Tous les champs sont obligatoires. 1");
        }

        // On vérifie que l'utilisateur existe.
        $userManager = new UserManager();
        $user = $userManager->getUserByLogin($login);
        if (!$user) {
            throw new Exception("L'utilisateur demandé n'existe pas.");
        }

        // On vérifie que le mot de passe est correct.
        if (!password_verify($password, $user->getPassword())) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            throw new Exception("Le mot de passe est incorrect : $hash");
        }

        // On connecte l'utilisateur.
        $_SESSION['user'] = $user;
        $_SESSION['idUser'] = $user->getId();

        // On redirige vers la page d'administration.
        Utils::redirect("admin");
    }

    /**
     * Déconnexion de l'utilisateur.
     * @return void
     */
    public function disconnectUser(): void
    {
        // On déconnecte l'utilisateur.
        unset($_SESSION['user']);

        // On redirige vers la page d'accueil.
        Utils::redirect("home");
    }

    /**
     * Affichage du formulaire d'ajout d'un article.
     * @return void
     */
    public function showUpdateArticleForm(): void
    {
        $this->checkIfUserIsConnected();

        // On récupère l'id de l'article s'il existe.
        $id = Utils::request("id", -1);

        // On récupère l'article associé.
        $articleManager = new ArticleManager();
        $article = $articleManager->getArticleById($id);

        // Si l'article n'existe pas, on en crée un vide. 
        if (!$article) {
            $article = new Article();
        }

        // On affiche la page de modification de l'article.
        $view = new View("Edition d'un article");
        $view->render("updateArticleForm", [
            'article' => $article
        ]);
    }

    /**
     * Ajout et modification d'un article. 
     * On sait si un article est ajouté car l'id vaut -1.
     * @return void
     */
    public function updateArticle(): void
    {
        $this->checkIfUserIsConnected();

        // On récupère les données du formulaire.
        $id = Utils::request("id", -1);
        $title = Utils::request("title");
        $content = Utils::request("content");

        // On vérifie que les données sont valides.
        if (empty($title) || empty($content)) {
            throw new Exception("Tous les champs sont obligatoires. 2");
        }

        // On crée l'objet Article.
        $article = new Article([
            'id' => $id, // Si l'id vaut -1, l'article sera ajouté. Sinon, il sera modifié.
            'title' => $title,
            'content' => $content,
            'id_user' => $_SESSION['idUser']
        ]);

        // On ajoute l'article.
        $articleManager = new ArticleManager();
        $articleManager->addOrUpdateArticle($article);

        // On redirige vers la page d'administration.
        Utils::redirect("admin");
    }

    /**
     * Suppression d'un article.
     * @return void
     */
    public function deleteArticle(): void
    {
        $this->checkIfUserIsConnected();

        $id = Utils::request("id", -1);

        // On supprime l'article.
        $articleManager = new ArticleManager();
        $articleManager->deleteArticle($id);

        // On redirige vers la page d'administration.
        Utils::redirect("admin");
    }

    public function manageComments(): void
    {
        // On vérifie que l'utilisateur est connecté.
        $this->checkIfUserIsConnected();

        // 1. Récupérer l'id de l'article dans l'URL
        $idArticle = Utils::request("id");

        // 2. Créer les managers
        $articleManager = new ArticleManager();
        $commentManager = new CommentManager();

        // 3. Récupérer l'article correspondant
        $article = $articleManager->getArticleById($idArticle);

        // 4. Récupérer tous les commentaires de cet article
        $comments = $commentManager->getCommentsByArticleId($idArticle);

        // 5. Afficher la vue de gestion des commentaires
        $view = new View("Gestion des commentaires");
        $view->render("adminComments", [
            'article'  => $article,
            'comments' => $comments,
        ]);
    }


    public function deleteComment(): void
    {
        // On vérifie que l'utilisateur est connecté.
        $this->checkIfUserIsConnected();

        // 1. Récupérer l'id du commentaire à supprimer
        $idComment  = Utils::request("id");

        // 2. Récupérer l'id de l'article pour revenir sur la bonne page
        $idArticle  = Utils::request("id_article");

        // 3. Supprimer le commentaire
        $commentManager = new CommentManager();
        $commentManager->deleteComment($idComment);

        // 4. Rediriger vers la page de gestion des commentaires de cet article
        Utils::redirect("manageComments&id=" . $idArticle);
    }
}
