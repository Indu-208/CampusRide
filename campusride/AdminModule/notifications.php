<?php
$pageTitle = 'Notifications';
$liveNotifications = [];
$notificationError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    foreach ($pdo->query(
        "SELECT m.id, m.maintenance_type, m.maintenance_date, m.status,
                v.vehicle_number, v.vehicle_name
         FROM maintenance_records m JOIN vehicles v ON v.id=m.vehicle_id
         WHERE (m.status='scheduled' AND m.maintenance_date<CURRENT_DATE())
            OR m.status='in_progress'
         ORDER BY m.maintenance_date ASC LIMIT 20"
    )->fetchAll(PDO::FETCH_ASSOC) as $maintenance) {
        $isOverdue = $maintenance['status'] === 'scheduled';
        $liveNotifications[] = [
            'category' => 'maintenance',
            'title' => $isOverdue ? 'Overdue vehicle service' : 'Vehicle currently in workshop',
            'message' => $maintenance['vehicle_name'] . ' (' . $maintenance['vehicle_number'] . ') - ' .
                $maintenance['maintenance_type'] . ' on ' . $maintenance['maintenance_date'],
            'created_at' => $maintenance['maintenance_date']
        ];
    }
    usort($liveNotifications, static function (array $a, array $b): int {
        return strcmp($b['created_at'], $a['created_at']);
    });
} catch (PDOException $e) {
    error_log($e->getMessage());
    $notificationError = 'Operational alerts are temporarily unavailable.';
}
include __DIR__ . '/adminincludes/adminheader.php'; 
include __DIR__ . '/adminincludes/adminsidebar.php'; 
?>

<style>
  :root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --light-bg: #FBF9CA;
    --white: #ffffff;
    --text-dark: #263326;
    --text-light: #5c6b58;
    --border: #dce3d1;
  }

  * {
    box-sizing: border-box;
  }

  body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: linear-gradient(180deg, rgba(251, 249, 202, 0.35) 0%, #f7f9f2 100%);
    color: var(--text-dark);
  }

  .main-content {
    margin-left: 260px;
    padding: 105px 30px 30px;
    min-height: 100vh;
    width: calc(100% - 260px);
  }

  /* Page Header */
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
    width: 100%;
  }

  .page-header h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 25px;
    margin: 0 0 6px;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .unread-badge {
    background: var(--accent);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    border: 1px solid var(--secondary);
  }

  .page-header p {
    color: var(--text-light);
    margin: 0;
    font-size: 14px;
  }

  .header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .btn-primary {
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 10px 18px;
    border-radius: 9px;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.25s;
  }

  .btn-primary:hover {
    background: #687d56;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(123, 146, 104, 0.25);
  }

  .btn-secondary {
    background: var(--white);
    color: var(--text-dark);
    border: 1px solid var(--border);
    padding: 10px 16px;
    border-radius: 9px;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: 0.2s;
  }

  .btn-secondary:hover {
    background: var(--light-bg);
    border-color: var(--primary);
  }

  /* Filter Tabs */
  .filter-tabs {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
    width: 100%;
  }

  .tab-btn {
    background: var(--white);
    border: 1px solid var(--border);
    color: var(--text-light);
    padding: 9px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
  }

  .tab-btn:hover {
    border-color: var(--primary);
    color: var(--text-dark);
  }

  .tab-btn.active {
    background: var(--primary);
    color: var(--white);
    border-color: var(--primary);
  }

  /* Notifications Container */
  .notif-wrapper {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
  }

  .notif-card {
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 16px 18px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    transition: 0.25s;
    background: var(--white);
    width: 100%;
  }

  .notif-card.unread {
    background: rgba(251, 249, 202, 0.45);
    border-left: 5px solid var(--primary);
  }

  .notif-card:hover {
    box-shadow: 0 5px 15px rgba(123, 146, 104, 0.12);
  }

  .notif-left {
    display: flex;
    gap: 14px;
    align-items: flex-start;
  }

  .notif-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: var(--light-bg);
    border: 1px solid var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
  }

  .notif-icon.alert {
    background: var(--accent);
    color: var(--text-dark);
  }

  .notif-title {
    font-size: 14px;
    font-weight: 700;
    margin: 0 0 4px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .new-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--primary);
    display: inline-block;
  }

  .notif-msg {
    font-size: 13px;
    color: var(--text-light);
    margin: 0 0 8px;
    line-height: 1.45;
  }

  .notif-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 11px;
    color: var(--text-light);
  }

  .cat-tag {
    background: #f2f5ed;
    border: 1px solid var(--border);
    color: var(--primary);
    padding: 2px 8px;
    border-radius: 6px;
    font-weight: 600;
  }

  .notif-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
  }

  .btn-icon {
    width: 32px;
    height: 32px;
    border-radius: 7px;
    border: 1px solid var(--border);
    background: var(--white);
    color: var(--primary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: 0.2s;
  }

  .btn-icon:hover {
    background: var(--light-bg);
    border-color: var(--primary);
  }

  .btn-icon.delete:hover {
    background: #fee2e2;
    border-color: #ef4444;
    color: #dc2626;
  }

  .empty-state {
    display: block;
    text-align: center;
    padding: 60px 20px;
    color: var(--text-light);
    font-size: 13px;
  }

  .empty-state i {
    font-size: 34px;
    color: var(--secondary);
    margin-bottom: 10px;
    display: block;
  }

  @media (max-width: 768px) {
    .main-content {
      margin-left: 0;
      width: 100%;
      padding: 95px 18px 25px;
    }
    .notif-card { flex-direction: column; }
    .notif-actions { align-self: flex-end; }
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Notifications <span class="unread-badge"><?= count($liveNotifications) ?> Live</span></h2>
      <p>Live alerts derived from maintenance records.</p>
    </div>
    <div class="header-actions">
      <button class="btn-secondary" type="button" disabled title="Admin read state is not supported by the existing database">
        <i class="fa-solid fa-check-double"></i> Mark All as Read
      </button>
      <button class="btn-primary" type="button" disabled title="Admin notification archive is not supported by the existing database">
        <i class="fa-solid fa-broom"></i> Clear Read
      </button>
    </div>
  </section>

  <!-- Category Filter Tabs -->
  <section class="filter-tabs">
    <button class="tab-btn active" onclick="filterNotifs('all', this)">All Alerts</button>
    <button class="tab-btn" disabled title="Unread state is not supported for admin alerts">Unread Only</button>
    <button class="tab-btn" onclick="filterNotifs('maintenance', this)">Maintenance</button>
    <button class="tab-btn" disabled title="No AI/GPS notification records are stored">AI &amp; Fleet GPS</button>
  </section>

  <!-- Notifications List -->
  <section class="notif-wrapper" id="notifList">
    <?php if ($notificationError !== ''): ?>
      <div class="empty-state" id="emptyState"><i class="fa-regular fa-bell-slash"></i><p><?= htmlspecialchars($notificationError) ?></p></div>
    <?php else: ?>
      <?php foreach ($liveNotifications as $notification): ?>
        <article class="notif-card" data-category="<?= htmlspecialchars($notification['category']) ?>">
          <div class="notif-left">
            <div class="notif-icon alert"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            <div>
              <p class="notif-title"><?= htmlspecialchars($notification['title']) ?></p>
              <p class="notif-msg"><?= htmlspecialchars($notification['message']) ?></p>
              <div class="notif-meta">
                <span class="cat-tag"><?= htmlspecialchars(ucfirst($notification['category'])) ?></span>
                <time><?= htmlspecialchars($notification['created_at']) ?></time>
                <span>Live record</span>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      <div class="empty-state" id="emptyState" style="<?= $liveNotifications ? 'display:none' : '' ?>">
        <i class="fa-regular fa-bell-slash"></i>
        <p>No live operational alerts.</p>
      </div>
    <?php endif; ?>
  </section>
</main>

<script>
  let currentFilter = 'all';

  function filterNotifs(category, btn) {
    currentFilter = category;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    let visibleCount = 0;
    document.querySelectorAll('.notif-card').forEach(card => {
      const matches = category === 'all' || card.dataset.category === category;

      card.style.display = matches ? 'flex' : 'none';
      if (matches) visibleCount++;
    });

    document.getElementById('emptyState').style.display = visibleCount === 0 ? 'block' : 'none';
  }

</script>