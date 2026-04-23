<?php
require_once 'auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$msg = '';

// ── DELETE ──────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM campaigns WHERE id = ?")->execute([$id]);
    header('Location: campaigns.php?msg=deleted');
    exit;
}

// ── QUICK STATUS CHANGE ─────────────────────────────────────
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id     = intval($_GET['id']);
    $status = in_array($_GET['status'], ['Active','Completed','Rejected']) ? $_GET['status'] : 'Active';
    $pdo->prepare("UPDATE campaigns SET status=? WHERE id=?")->execute([$status, $id]);
    header('Location: campaigns.php?msg=updated');
    exit;
}

// ── EDIT LOAD ────────────────────────────────────────────────
$edit_id       = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_campaign = $edit_id ? getCampaignById($pdo, $edit_id) : null;

// ── SAVE (INSERT / UPDATE) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = sanitize($_POST['title']        ?? '');
    $description   = sanitize($_POST['description']  ?? '');
    $target_amount = floatval($_POST['target_amount'] ?? 0);
    $image         = sanitize($_POST['image']         ?? '');
    $status        = in_array($_POST['status'] ?? '', ['Active','Completed','Rejected'])
                     ? $_POST['status'] : 'Active';
    $is_urgent     = isset($_POST['is_urgent']) ? 1 : 0;

    if (empty($title) || $target_amount <= 0) {
        $msg = '<div class="admin-alert admin-alert-danger"><i class="fas fa-circle-xmark"></i> Title and target amount are required.</div>';
    } else {
        $post_id = intval($_POST['id'] ?? 0);
        if ($post_id > 0) {
            $pdo->prepare("UPDATE campaigns SET title=?,description=?,target_amount=?,image=?,status=?,is_urgent=? WHERE id=?")
                ->execute([$title,$description,$target_amount,$image,$status,$is_urgent,$post_id]);
            header('Location: campaigns.php?msg=updated');
        } else {
            $pdo->prepare("INSERT INTO campaigns (title,description,target_amount,image,status,is_urgent) VALUES (?,?,?,?,?,?)")
                ->execute([$title,$description,$target_amount,$image,$status,$is_urgent]);
            header('Location: campaigns.php?msg=added');
        }
        exit;
    }
}

// ── FETCH ALL CAMPAIGNS ──────────────────────────────────────
$campaigns = getAllCampaigns($pdo);

// ── MESSAGE ──────────────────────────────────────────────────
if (!$msg && isset($_GET['msg'])) {
    $msgs = [
        'added'   => ['success','<i class="fas fa-check-circle"></i> Campaign created successfully!'],
        'updated' => ['success','<i class="fas fa-check-circle"></i> Campaign updated successfully!'],
        'deleted' => ['danger', '<i class="fas fa-trash"></i> Campaign deleted.'],
    ];
    if (isset($msgs[$_GET['msg']])) {
        [$type, $text] = $msgs[$_GET['msg']];
        $msg = "<div class='admin-alert admin-alert-{$type}'>{$text}</div>";
    }
}
?>
<?php include 'header.php'; ?>

<?php echo $msg; ?>

<!-- ===== FORM CARD ===== -->
<div class="admin-form-card">
    <h3>
        <i class="fas fa-<?php echo $edit_id ? 'pen-to-square' : 'circle-plus'; ?>"></i>
        <?php echo $edit_id ? 'Edit Campaign' : 'Create New Campaign'; ?>
    </h3>

    <form method="POST" action="campaigns.php">
        <?php if ($edit_id): ?>
            <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
        <?php endif; ?>

        <div class="form-grid-2">
            <div>
                <label class="admin-form-label">Campaign Title <span style="color:var(--danger);">*</span></label>
                <input type="text" name="title" class="admin-form-control" required
                       placeholder="e.g. Flood Relief – Northern District"
                       value="<?php echo $edit_campaign ? htmlspecialchars($edit_campaign['title']) : ''; ?>">
            </div>
            <div>
                <label class="admin-form-label">Target Amount (USD) <span style="color:var(--danger);">*</span></label>
                <input type="number" step="0.01" min="1" name="target_amount" class="admin-form-control" required
                       placeholder="50000"
                       value="<?php echo $edit_campaign ? $edit_campaign['target_amount'] : ''; ?>">
            </div>
        </div>

        <div style="margin-top:16px;">
            <label class="admin-form-label">Description <span style="color:var(--danger);">*</span></label>
            <textarea name="description" class="admin-form-control" rows="4" required
                      placeholder="Describe the disaster, who is affected, and how funds will be used…"><?php echo $edit_campaign ? htmlspecialchars($edit_campaign['description']) : ''; ?></textarea>
        </div>

        <div class="form-grid-2" style="margin-top:16px;">
            <div>
                <label class="admin-form-label">Campaign Image URL</label>
                <input type="url" name="image" class="admin-form-control" id="imageUrlInput"
                       placeholder="https://images.unsplash.com/…"
                       value="<?php echo $edit_campaign ? htmlspecialchars($edit_campaign['image']) : ''; ?>">
                <div class="img-preview-wrap">
                    <img id="imagePreview" src="<?php echo $edit_campaign ? htmlspecialchars($edit_campaign['image']) : ''; ?>"
                         style="display:<?php echo ($edit_campaign && $edit_campaign['image']) ? 'block' : 'none'; ?>; max-width:220px; border-radius:8px; margin-top:10px; border:2px solid #e8eaf0;">
                </div>
            </div>
            <div>
                <label class="admin-form-label">Campaign Status</label>
                <select name="status" class="admin-form-control">
                    <?php foreach (['Active','Completed','Rejected'] as $s): ?>
                    <option value="<?php echo $s; ?>"
                            <?php echo ($edit_campaign && $edit_campaign['status'] === $s) ? 'selected' : (!$edit_campaign && $s === 'Active' ? 'selected' : ''); ?>>
                        <?php echo $s; ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <div style="margin-top:16px;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_urgent" value="1"
                               <?php echo ($edit_campaign && $edit_campaign['is_urgent']) ? 'checked' : ''; ?>>
                        <span>Mark as <strong style="color:var(--danger);">Urgent</strong> (highlights campaign with red badge)</span>
                    </label>
                </div>
            </div>
        </div>

        <div style="margin-top:22px;display:flex;gap:12px;align-items:center;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-<?php echo $edit_id ? 'floppy-disk' : 'plus'; ?>"></i>
                <?php echo $edit_id ? 'Save Changes' : 'Create Campaign'; ?>
            </button>
            <?php if ($edit_id): ?>
            <a href="campaigns.php" class="btn" style="background:#f0f2f8;color:var(--text-body);">
                <i class="fas fa-xmark"></i> Cancel
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ===== CAMPAIGNS TABLE ===== -->
<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3><i class="fas fa-list" style="color:var(--primary);margin-right:8px;"></i> All Campaigns (<?php echo count($campaigns); ?>)</h3>
        <div class="search-bar">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="campaignSearch" placeholder="Search campaigns…" oninput="filterTable(this.value)">
        </div>
    </div>

    <table class="admin-table" id="campaignTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Campaign</th>
                <th>Target</th>
                <th>Collected</th>
                <th>Progress</th>
                <th>Status</th>
                <th>Donors</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($campaigns)): ?>
            <tr><td colspan="8"><div class="empty-state" style="padding:40px;"><i class="fas fa-folder-open"></i><p>No campaigns yet. Create one above!</p></div></td></tr>
            <?php else: foreach ($campaigns as $camp):
                $pct = calculateProgress($camp['collected_amount'], $camp['target_amount']);
            ?>
            <tr>
                <td data-label="ID" class="td-muted">#<?php echo $camp['id']; ?></td>
                <td data-label="Campaign">
                    <div style="font-weight:600;color:var(--text-dark);margin-bottom:2px;">
                        <?php echo htmlspecialchars($camp['title']); ?>
                    </div>
                    <?php if ($camp['is_urgent']): ?>
                        <span class="pill" style="background:#fee2e2;color:var(--danger);font-size:0.68rem;">
                            <i class="fas fa-bolt"></i> Urgent
                        </span>
                    <?php endif; ?>
                </td>
                <td data-label="Target"><?php echo formatCurrency($camp['target_amount']); ?></td>
                <td data-label="Collected" style="font-weight:600;color:var(--success);"><?php echo formatCurrency($camp['collected_amount']); ?></td>
                <td data-label="Progress">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div class="mini-progress">
                            <div class="mini-progress-fill" style="width:<?php echo $pct; ?>%;"></div>
                        </div>
                        <span style="font-size:0.78rem;font-weight:600;color:var(--text-secondary);"><?php echo $pct; ?>%</span>
                    </div>
                </td>
                <td data-label="Status"><?php echo statusPill($camp['status']); ?></td>
                <td data-label="Donors" class="td-muted"><?php echo number_format($camp['donor_count']); ?></td>
                <td data-label="Actions">
                    <div class="actions-cell">
                        <a href="campaigns.php?edit=<?php echo $camp['id']; ?>"
                           class="btn btn-sm" style="background:#f0f9ff;color:#2563eb;" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>
                        <?php if ($camp['status'] !== 'Active'): ?>
                        <a href="campaigns.php?status=Active&id=<?php echo $camp['id']; ?>"
                           class="btn btn-sm" style="background:#dcfce7;color:var(--success);" title="Set Active">
                            <i class="fas fa-check"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($camp['status'] !== 'Rejected'): ?>
                        <a href="campaigns.php?status=Rejected&id=<?php echo $camp['id']; ?>"
                           class="btn btn-sm" style="background:#fef3c7;color:#92400e;" title="Reject">
                            <i class="fas fa-xmark"></i>
                        </a>
                        <?php endif; ?>
                        <a href="campaigns.php?delete=<?php echo $camp['id']; ?>"
                           class="btn btn-sm" style="background:#fee2e2;color:var(--danger);" title="Delete"
                           onclick="return confirmDelete('Delete &quot;<?php echo htmlspecialchars(addslashes($camp['title'])); ?>&quot;?')">
                            <i class="fas fa-trash"></i>
                        </a>
                        <a href="../campaign.php?id=<?php echo $camp['id']; ?>" target="_blank"
                           class="btn btn-sm" style="background:#f4f5f8;color:var(--text-secondary);" title="Preview">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<script>
function filterTable(q) {
    const rows = document.querySelectorAll('#campaignTable tbody tr');
    q = q.toLowerCase();
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>
