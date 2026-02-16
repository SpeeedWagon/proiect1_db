<?php
// This file is intended to be included by index.php,
// where session_start() is already called and $pdo is initialized.

// Double-check admin privileges (defense in depth)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    echo "<p class='alert alert-danger'>Access Denied. You must be an administrator.</p>";
    return; // Stop further processing of this file
}

// --- Comment Management Variables ---
$commentsWithUsers = [];
$fetchError = null; // For comment fetching
$statusMessage = ''; // For success messages for comments
$errorMessage = '';  // For error messages for comments
$searchTerm = $_GET['search_term'] ?? ''; // Comment search term
$errorEditCommentId = null;

// --- User Management Variables ---
$allUsers = [];
$fetchUsersError = null; // For user fetching
$avatarUpdateStatusMessage = ''; // For avatar success
$avatarUpdateErrorMessage = '';  // For avatar errors
$userSearchTerm = $_GET['user_search_term'] ?? ''; // User search term

// Handle status messages from URL (set by index.php after POST actions for comments)
if (isset($_GET['status'])) {
    // ... (keep all your existing comment status cases from previous version) ...
    // e.g., case 'admin_comment_deleted_success': $statusMessage = "..."; break;
    // Make sure to include all of them
    switch ($_GET['status']) {
        case 'admin_comment_deleted_success':
            $statusMessage = "Comentariul a fost șters cu succes.";
            break;
        case 'admin_delete_error_db':
            $errorMessage = "A apărut o eroare la baza de date în timpul ștergerii comentariului. Verificați log-urile serverului.";
            break;
        case 'admin_delete_invalid_id':
            $errorMessage = "ID-ul comentariului pentru ștergere este invalid.";
            break;
        case 'admin_comment_not_found_or_delete_failed':
            $errorMessage = "Comentariul nu a fost găsit sau ștergerea a eșuat (posibil deja șters).";
            break;
        case 'admin_comment_updated_success':
            $statusMessage = "Comentariul a fost actualizat cu succes.";
            break;
        case 'admin_comment_update_no_change':
            $statusMessage = "Comentariul nu a fost modificat (posibil conținut identic sau comentariul nu a fost găsit).";
            break;
        case 'admin_update_invalid_id':
            $errorMessage = "ID-ul comentariului pentru actualizare este invalid.";
            break;
        case 'admin_update_empty_content':
            $errorMessage = "Conținutul comentariului nu poate fi gol.";
            if (isset($_GET['comment_id_error'])) {
                $errorEditCommentId = (int)$_GET['comment_id_error'];
            }
            break;
        case 'admin_comment_not_found_for_update':
            $errorMessage = "Comentariul specificat pentru actualizare nu a fost găsit.";
            break;
        case 'admin_update_error_db':
            $errorMessage = "A apărut o eroare la baza de date în timpul actualizării comentariului.";
            break;
    }
}

// Handle avatar update status messages
if (isset($_GET['avatar_status'])) {
    switch ($_GET['avatar_status']) {
        case 'success':
            $avatarUpdateStatusMessage = "Avatarul utilizatorului a fost actualizat cu succes.";
            break;
        // ... (include all avatar status cases from the previous version) ...
        case 'error_upload':
            $avatarUpdateErrorMessage = "A apărut o eroare la încărcarea fișierului. (Cod eroare: " . htmlspecialchars($_GET['err_code'] ?? 'N/A') . ")";
            break;
        case 'error_file_type':
            $avatarUpdateErrorMessage = "Tipul de fișier nu este permis. Vă rugăm încărcați JPG, JPEG, PNG, sau GIF.";
            break;
        case 'error_file_size':
            $avatarUpdateErrorMessage = "Fișierul este prea mare. Limita maximă este 2MB.";
            break;
        case 'error_db':
            $avatarUpdateErrorMessage = "A apărut o eroare la actualizarea bazei de date pentru avatar.";
            break;
        case 'error_no_file':
            $avatarUpdateErrorMessage = "Nu a fost selectat niciun fișier pentru încărcare.";
            break;
        case 'error_user_not_found':
            $avatarUpdateErrorMessage = "Utilizatorul specificat nu a fost găsit.";
            break;
         case 'error_move_file':
            $avatarUpdateErrorMessage = "Nu s-a putut muta fișierul încărcat în directorul destinație. Verificați permisiunile.";
            break;
         case 'error_dir_not_writable':
            $avatarUpdateErrorMessage = "Directorul de încărcare nu are permisiuni de scriere.";
            break;
    }
}


// --- Fetch Comments ---
try {
    $sql = "SELECT
                c.id AS comment_id, c.content, c.created_at AS comment_created_at,
                c.updated_at AS comment_updated_at, u.id AS user_id,
                u.user_name, u.profile_image_path
            FROM comments c LEFT JOIN users u ON c.user_id = u.id";
    $params = [];
    if (!empty($searchTerm)) {
        $sql .= " WHERE c.content LIKE :searchTerm";
        $params[':searchTerm'] = '%' . $searchTerm . '%';
    }
    $sql .= " ORDER BY c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $commentsWithUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Admin page: Error fetching comments: " . $e->getMessage());
    $fetchError = "Nu s-au putut prelua comentariile din baza de date.";
}

$defaultAvatarPath = 'uploads/avatars/default-avatar.png';
?>

<div class="container mt-4 mb-4">
    <h2>Admin Panel - Toate Comentariile Utilizatorilor</h2>

    <?php if ($statusMessage): /* For comment messages */ ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($statusMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage): /* For comment messages */ ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($errorMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($fetchError): ?>
        <div class="alert alert-warning">
            <?php echo htmlspecialchars($fetchError); ?>
        </div>
    <?php endif; ?>

    <!-- Search Form for Comments -->
    <form method="GET" action="index.php" class="mb-3">
        <input type="hidden" name="page" value="admin">
        <?php if (!empty($userSearchTerm)): /* Preserve user search term */ ?>
            <input type="hidden" name="user_search_term" value="<?php echo htmlspecialchars($userSearchTerm); ?>">
        <?php endif; ?>
        <div class="row g-2">
            <div class="col-sm-9 col-md-8 col-lg-6">
                <input type="text" name="search_term" class="form-control" placeholder="Căutare în conținutul comentariilor..." value="<?php echo htmlspecialchars($searchTerm); ?>">
            </div>
            <div class="col-sm-3 col-md-2 col-lg-2">
                <button type="submit" class="btn btn-primary w-100">Caută Comentarii</button>
            </div>
            <?php if (!empty($searchTerm)): ?>
            <div class="col-sm-12 col-md-2 col-lg-2 mt-2 mt-sm-0">
                <a href="index.php?page=admin<?php echo !empty($userSearchTerm) ? '&user_search_term=' . urlencode($userSearchTerm) : ''; ?>" class="btn btn-secondary w-100">Resetează Căut. Comentarii</a>
            </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($commentsWithUsers) && !$fetchError): ?>
        <div class="alert alert-info">
            <?php echo !empty($searchTerm) ? 'Niciun comentariu găsit care să corespundă termenului de căutare.' : 'Niciun comentariu găsit în sistem.'; ?>
        </div>
    <?php elseif (!empty($commentsWithUsers)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover align-middle">
                <thead class="thead-dark">
                    <tr>
                        <th>ID Com.</th> <th style="min-width: 200px;">Utilizator</th> <th>Conținut Comentariu</th>
                        <th>Data Postării</th> <th>Ultima Modificare</th> <th style="min-width: 180px;">Acțiuni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commentsWithUsers as $item):
                        $isEditingThisComment = ($errorEditCommentId === (int)$item['comment_id']);
                    ?>
                        <tr id="comment-row-<?php echo htmlspecialchars($item['comment_id']); ?>">
                            <td><?php echo htmlspecialchars($item['comment_id']); ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php /* Avatar display logic - keep as is from previous version */
                                    $avatarSrc = null;
                                    if (!empty($item['profile_image_path']) && file_exists($item['profile_image_path'])) {
                                        $avatarSrc = $item['profile_image_path'];
                                    } elseif (file_exists($defaultAvatarPath)) {
                                        $avatarSrc = $defaultAvatarPath;
                                    }
                                    ?>
                                    <?php if ($avatarSrc): ?>
                                        <img src="<?php echo htmlspecialchars($avatarSrc); ?>?t=<?php echo time(); ?>"
                                             alt="<?php echo htmlspecialchars($item['user_name'] ?? 'User'); ?>'s avatar"
                                             class="rounded-circle me-2 flex-shrink-0"
                                             style="width: 40px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle me-2 bg-secondary flex-shrink-0" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-person-fill" viewBox="0 0 16 16">
                                              <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6"/>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <div class="flex-grow-1">
                                        <?php if ($item['user_name']): ?>
                                            <strong><?php echo htmlspecialchars($item['user_name']); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo htmlspecialchars($item['user_id']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Utilizator șters sau necunoscut</span><br>
                                            <small class="text-muted">ID: <?php echo htmlspecialchars($item['user_id']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td id="content-cell-<?php echo $item['comment_id']; ?>">
                                <div class="comment-display-<?php echo $item['comment_id']; ?>" style="<?php echo $isEditingThisComment ? 'display:none;' : 'display:block;'; ?>">
                                    <?php echo nl2br(htmlspecialchars($item['content'])); ?>
                                </div>
                                <div class="comment-edit-form-<?php echo $item['comment_id']; ?>" style="<?php echo $isEditingThisComment ? 'display:block;' : 'display:none;'; ?>">
                                    <form action="index.php?page=admin" method="POST" class="mt-2">
                                        <input type="hidden" name="action" value="update_comment_admin">
                                        <input type="hidden" name="comment_id" value="<?php echo htmlspecialchars($item['comment_id']); ?>">
                                        <?php if (!empty($searchTerm)): /* Pass comment search term if present */ ?>
                                            <input type="hidden" name="search_term_hidden" value="<?php echo htmlspecialchars($searchTerm); ?>">
                                        <?php endif; ?>
                                        <?php if (!empty($userSearchTerm)): /* Pass user search term if present */ ?>
                                            <input type="hidden" name="user_search_term_hidden" value="<?php echo htmlspecialchars($userSearchTerm); ?>">
                                        <?php endif; ?>
                                        <textarea name="comment_content" class="form-control mb-2" rows="3"><?php echo htmlspecialchars($item['content']); ?></textarea>
                                        <button type="submit" class="btn btn-sm btn-success"> Salvează </button>
                                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleEditMode(<?php echo $item['comment_id']; ?>, false)"> Anulează </button>
                                    </form>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars(date('d M Y, H:i:s', strtotime($item['comment_created_at']))); ?></td>
                            <td><?php echo htmlspecialchars(date('d M Y, H:i:s', strtotime($item['comment_updated_at']))); ?></td>
                            <td>
                                <div class="actions-container-<?php echo $item['comment_id']; ?>" style="<?php echo $isEditingThisComment ? 'display:none;' : 'display:inline-block;'; ?>">
                                    <button type="button" class="btn btn-sm btn-warning mb-1" onclick="toggleEditMode(<?php echo $item['comment_id']; ?>, true)" title="Editează comentariul"> Editează </button>
                                    <form action="index.php?page=admin" method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete_comment_admin">
                                        <input type="hidden" name="comment_id" value="<?php echo htmlspecialchars($item['comment_id']); ?>">
                                        <?php if (!empty($searchTerm)): /* Pass comment search term if present */ ?>
                                            <input type="hidden" name="search_term_hidden" value="<?php echo htmlspecialchars($searchTerm); ?>">
                                        <?php endif; ?>
                                        <?php if (!empty($userSearchTerm)): /* Pass user search term if present */ ?>
                                            <input type="hidden" name="user_search_term_hidden" value="<?php echo htmlspecialchars($userSearchTerm); ?>">
                                        <?php endif; ?>
                                        <button type="submit" class="btn btn-sm btn-danger mb-1" title="Șterge comentariul" onclick="return confirm('Sunteți sigur că doriți să ștergeți acest comentariu?');"> Șterge </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<hr class="my-5">

<!-- --- User Avatar Management Section --- -->
<?php
// --- Fetch Users ---
try {
    $userSql = "SELECT id, user_name, profile_image_path FROM users";
    $userParams = [];
    if (!empty($userSearchTerm)) {
        $userSql .= " WHERE user_name LIKE :userSearchTerm OR id LIKE :userIdSearchTerm"; // Search by username or ID
        $userParams[':userSearchTerm'] = '%' . $userSearchTerm . '%';
        $userParams[':userIdSearchTerm'] = $userSearchTerm . '%'; // For ID, exact match or starts with
    }
    $userSql .= " ORDER BY user_name ASC";

    $stmtUsers = $pdo->prepare($userSql);
    $stmtUsers->execute($userParams);
    $allUsers = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Admin page: Error fetching users for avatar management: " . $e->getMessage());
    $fetchUsersError = "Nu s-au putut prelua utilizatorii din baza de date pentru administrarea avatarelor.";
}
?>

<div class="container mt-4 mb-4">
    <h2>Administrare Utilizatori și Avatare</h2>

    <?php if ($avatarUpdateStatusMessage): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($avatarUpdateStatusMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($avatarUpdateErrorMessage): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($avatarUpdateErrorMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($fetchUsersError): ?>
        <div class="alert alert-warning">
            <?php echo htmlspecialchars($fetchUsersError); ?>
        </div>
    <?php endif; ?>

    <!-- Search Form for Users -->
    <form method="GET" action="index.php" class="mb-3">
        <input type="hidden" name="page" value="admin">
        <?php if (!empty($searchTerm)): /* Preserve comment search term */ ?>
            <input type="hidden" name="search_term" value="<?php echo htmlspecialchars($searchTerm); ?>">
        <?php endif; ?>
        <div class="row g-2">
            <div class="col-sm-9 col-md-8 col-lg-6">
                <input type="text" name="user_search_term" class="form-control" placeholder="Căutare utilizatori după nume sau ID..." value="<?php echo htmlspecialchars($userSearchTerm); ?>">
            </div>
            <div class="col-sm-3 col-md-2 col-lg-2">
                <button type="submit" class="btn btn-info w-100">Caută Utilizatori</button>
            </div>
            <?php if (!empty($userSearchTerm)): ?>
            <div class="col-sm-12 col-md-2 col-lg-2 mt-2 mt-sm-0">
                <a href="index.php?page=admin<?php echo !empty($searchTerm) ? '&search_term=' . urlencode($searchTerm) : ''; ?>" class="btn btn-secondary w-100">Resetează Căut. Utilizatori</a>
            </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($allUsers) && !$fetchUsersError): ?>
        <div class="alert alert-info">
             <?php echo !empty($userSearchTerm) ? 'Niciun utilizator găsit care să corespundă termenului de căutare.' : 'Niciun utilizator găsit în sistem.'; ?>
        </div>
    <?php elseif (!empty($allUsers)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover align-middle">
                <thead class="thead-dark">
                    <tr>
                        <th>ID Utilizator</th> <th>Nume Utilizator</th> <th>Avatar Curent</th>
                        <th style="min-width: 300px;">Schimbă Avatar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $currentUser): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($currentUser['id']); ?></td>
                            <td><?php echo htmlspecialchars($currentUser['user_name']); ?></td>
                            <td>
                                <?php /* User Avatar display - keep as is from previous version */
                                $userAvatarSrc = null;
                                if (!empty($currentUser['profile_image_path']) && file_exists($currentUser['profile_image_path'])) {
                                    $userAvatarSrc = $currentUser['profile_image_path'];
                                } elseif (file_exists($defaultAvatarPath)) {
                                    $userAvatarSrc = $defaultAvatarPath;
                                }
                                ?>
                                <?php if ($userAvatarSrc): ?>
                                    <img src="<?php echo htmlspecialchars($userAvatarSrc); ?>?t=<?php echo time(); ?>"
                                         alt="<?php echo htmlspecialchars($currentUser['user_name']); ?>'s avatar"
                                         class="rounded-circle"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                     <div class="rounded-circle bg-secondary" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25" fill="currentColor" class="bi bi-person-fill" viewBox="0 0 16 16">
                                          <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="index.php?page=admin" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="update_user_avatar_admin">
                                    <input type="hidden" name="user_id_for_avatar" value="<?php echo htmlspecialchars($currentUser['id']); ?>">
                                     <?php if (!empty($searchTerm)): /* Pass comment search term if present */ ?>
                                        <input type="hidden" name="search_term_hidden" value="<?php echo htmlspecialchars($searchTerm); ?>">
                                    <?php endif; ?>
                                    <?php if (!empty($userSearchTerm)): /* Pass user search term if present */ ?>
                                        <input type="hidden" name="user_search_term_hidden" value="<?php echo htmlspecialchars($userSearchTerm); ?>">
                                    <?php endif; ?>
                                    <div class="input-group">
                                        <input type="file" name="new_avatar" class="form-control form-control-sm" required accept="image/png, image/jpeg, image/gif">
                                        <button type="submit" class="btn btn-sm btn-outline-primary"> Încarcă </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleEditMode(commentId, isEditing) {
    // ... (keep your existing toggleEditMode JavaScript function from the previous version)
    const displayDiv = document.querySelector('.comment-display-' + commentId);
    const editFormDiv = document.querySelector('.comment-edit-form-' + commentId);
    const actionsContainer = document.querySelector('.actions-container-' + commentId);

    if (isEditing) {
        document.querySelectorAll('.comment-edit-form').forEach(form => {
            if (form !== editFormDiv) {
                const otherId = form.className.match(/comment-edit-form-(\d+)/)[1];
                if (otherId) {
                    toggleEditMode(otherId, false);
                }
            }
        });

        if(displayDiv) displayDiv.style.display = 'none';
        if(editFormDiv) editFormDiv.style.display = 'block';
        if(actionsContainer) actionsContainer.style.display = 'none';
        if(editFormDiv) {
            const textarea = editFormDiv.querySelector('textarea');
            if (textarea) textarea.focus();
        }
    } else {
        if(displayDiv) displayDiv.style.display = 'block';
        if(editFormDiv) editFormDiv.style.display = 'none';
        if(actionsContainer) actionsContainer.style.display = 'inline-block';
    }
}
</script>