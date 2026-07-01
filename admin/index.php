<?php
session_start();
require_once __DIR__ . '/../api/db.php';

define('ADMIN_LOGIN', 'admin');
define('ADMIN_PASS',  'admin123');

if (!empty($_POST['admin_login'])) {
    if ($_POST['admin_login'] === ADMIN_LOGIN && $_POST['admin_pass'] === ADMIN_PASS) {
        $_SESSION['admin'] = true;
    } else {
        $loginError = 'Неверный логин или пароль';
    }
}
if (!empty($_GET['logout'])) {
    unset($_SESSION['admin']);
}

$msg = '';
if (!empty($_SESSION['admin'])) {
    $db     = getDB();
    
    try {
        $db->exec("SET SESSION sql_mode = ''");
        $existingViews = $db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($existingViews as $viewName) {
            try {
                $createSql = $db->query("SHOW CREATE VIEW `$viewName`")->fetch();
                if ($createSql) {
                    $createStmt = $createSql['Create View'];
                    $newStmt = preg_replace('/DEFINER=`[^`]+`@`[^`]+`/i', 'DEFINER=CURRENT_USER', $createStmt);
                    if ($newStmt != $createStmt) {
                        $db->exec("DROP VIEW IF EXISTS `$viewName`");
                        $db->exec($newStmt);
                    }
                }
            } catch (Exception $e) {
            }
        }
    } catch (Exception $e) {
    }
    
    $action = isset($_POST['crud_action']) ? $_POST['crud_action'] : '';
    $table  = preg_replace('/[^A-Z_]/', '', strtoupper(isset($_POST['crud_table']) ? $_POST['crud_table'] : ''));
    $ALLOWED = array('USERS','APPOINTMENTS','COSMETICS','REVIEWS','SOLARIUMS','SOLARIUM_TYPES','SUBSCRIPTIONS');

    if ($action && in_array($table, $ALLOWED)) {
        try {
            $pkMap = array(
                'USERS'          => 'id_user',
                'APPOINTMENTS'   => 'id_appointment',
                'COSMETICS'      => 'id_cosmetic',
                'REVIEWS'        => 'id_review',
                'SOLARIUMS'      => 'id_solarium',
                'SOLARIUM_TYPES' => 'id_type',
                'SUBSCRIPTIONS'  => 'id_subscription',
            );

            if ($action === 'delete') {
                $pk  = $pkMap[$table];
                $id  = (int)$_POST['pk_value'];
                $st  = $db->prepare("DELETE FROM `$table` WHERE `$pk` = ?");
                $st->execute(array($id));
                $msg = 'Запись удалена';

            } elseif ($action === 'insert' || $action === 'update') {
                $skip = array('crud_action','crud_table','pk_value','pk_col');
                $cols = array();
                foreach (array_keys($_POST) as $k) {
                    if (!in_array($k, $skip)) $cols[] = $k;
                }
                $vals = array();
                foreach ($cols as $k) {
                    $vals[] = ($_POST[$k] === '') ? null : $_POST[$k];
                }

                if ($action === 'insert') {
                    $colList = implode(',', array_map(function($c){ return "`$c`"; }, $cols));
                    $ph      = implode(',', array_fill(0, count($cols), '?'));
                    $st = $db->prepare("INSERT INTO `$table` ($colList) VALUES ($ph)");
                    $st->execute($vals);
                    $msg = 'Запись добавлена';
                } else {
                    $pkCol = $_POST['pk_col'];
                    $pkVal = $_POST['pk_value'];
                    $sets  = implode(',', array_map(function($c){ return "`$c`=?"; }, $cols));
                    $st    = $db->prepare("UPDATE `$table` SET $sets WHERE `$pkCol`=?");
                    $vals[] = $pkVal;
                    $st->execute($vals);
                    $msg = 'Запись обновлена';
                }
            }
        } catch (Exception $e) {
            $msg = 'Ошибка: ' . $e->getMessage();
        }
    }
}

$TABLES = array(
    'USERS'          => array('pk'=>'id_user',         'cols'=>array('id_user','surname','name','phone','email','password')),
    'APPOINTMENTS'   => array('pk'=>'id_appointment',  'cols'=>array('id_appointment','appointment_date','appointment_time','duration','id_solarium','id_user')),
    'COSMETICS'      => array('pk'=>'id_cosmetic',     'cols'=>array('id_cosmetic','product_name','description','price','id_type')),
    'REVIEWS'        => array('pk'=>'id_review',       'cols'=>array('id_review','review_text','rating','id_user')),
    'SOLARIUMS'      => array('pk'=>'id_solarium',     'cols'=>array('id_solarium','status','id_type')),
    'SOLARIUM_TYPES' => array('pk'=>'id_type',         'cols'=>array('id_type','type_name','price')),
    'SUBSCRIPTIONS'  => array('pk'=>'id_subscription', 'cols'=>array('id_subscription','time_left','valid_until','id_user')),
);

$VIEWS = array(
    'available_solariums',
    'client_sessions',
    'popular_solarium_types',
    'tanning_cosmetics',
    'today_sessions'
);

$currentTable = isset($_GET['table']) ? $_GET['table'] : 'USERS';
$currentView  = isset($_GET['view'])  ? $_GET['view']  : null;

function e($v) { return htmlspecialchars((string)($v !== null ? $v : ''), ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Админ-панель — Мулатка в пене</title>
<link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Comfortaa',sans-serif;background:#1a0030;color:#fff;min-height:100vh}
.admin-header{background:#3a0060;padding:16px 32px;display:flex;align-items:center;gap:24px;box-shadow:0 2px 16px rgba(180,80,255,.4)}
.admin-header h1{font-size:20px;color:#e0b8ff}
.admin-header a{color:#c077e8;text-decoration:none;font-size:14px}
.admin-body{display:flex;min-height:calc(100vh - 60px)}
.sidebar{width:220px;background:#2a0050;padding:20px 0;flex-shrink:0}
.sidebar h3{font-size:12px;color:#9060c0;padding:12px 20px 6px;text-transform:uppercase;letter-spacing:1px}
.sidebar a{display:block;padding:10px 20px;color:#d0a8f0;text-decoration:none;font-size:14px;transition:background .15s}
.sidebar a:hover{background:#3a0060;color:#fff}
.sidebar a.active{background:#7b3fa0;color:#fff}
.main{flex:1;padding:28px 32px;overflow:auto}
.msg{background:#4a1870;border-left:4px solid #c077e8;padding:10px 16px;margin-bottom:20px;border-radius:8px;font-size:14px}
.msg.err{border-color:#e74c3c;background:#3a0020}
.card{background:#2a0050;border-radius:16px;padding:24px;margin-bottom:24px}
.card h2{font-size:18px;color:#e0b8ff;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{background:#3a0060;color:#d0a8f0;padding:10px 12px;text-align:left;white-space:nowrap}
td{padding:9px 12px;border-bottom:1px solid #3a1060;color:#e0d0f0;vertical-align:top;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
tr:hover td{background:#3a0060}
.btn{display:inline-block;padding:7px 16px;border:none;border-radius:100px;cursor:pointer;font-family:'Comfortaa',sans-serif;font-size:13px;font-weight:700;text-decoration:none;transition:background .15s}
.btn-purple{background:#7b3fa0;color:#fff}.btn-purple:hover{background:#9d4dd4}
.btn-red{background:#8b1a1a;color:#fff}.btn-red:hover{background:#c0392b}
.btn-green{background:#1a5e1a;color:#fff}.btn-green:hover{background:#27ae60}
.btn-sm{padding:5px 12px;font-size:12px}
input,textarea,select{width:100%;padding:9px 14px;background:#3a0060;border:1px solid #6030a0;border-radius:8px;color:#fff;font-family:'Comfortaa',sans-serif;font-size:13px;outline:none;margin-bottom:4px}
input:focus,textarea:focus{border-color:#c077e8}
textarea{resize:vertical;min-height:70px}
.form-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-bottom:16px}
.form-group label{display:block;font-size:12px;color:#a080d0;margin-bottom:4px}
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:1000;align-items:center;justify-content:center}
.modal-bg.open{display:flex}
.modal{background:#2a0050;border-radius:16px;padding:28px;width:560px;max-width:96vw;max-height:90vh;overflow:auto;border:1px solid #6030a0}
.modal h3{margin-bottom:20px;color:#e0b8ff;font-size:17px}
.login-wrap{display:flex;align-items:center;justify-content:center;min-height:100vh}
.login-card{background:#2a0050;border-radius:20px;padding:40px;width:340px;text-align:center}
.login-card h2{margin-bottom:24px;color:#e0b8ff}
.login-card input{margin-bottom:12px}
.err-text{color:#e74c3c;font-size:13px;margin-bottom:12px}
</style>
</head>
<body>

<?php if (empty($_SESSION['admin'])): ?>
<div class="login-wrap">
  <div class="login-card">
    <h2>Админ-панель</h2>
    <?php if (!empty($loginError)): ?><p class="err-text"><?= e($loginError) ?></p><?php endif ?>
    <form method="POST">
      <input type="text"     name="admin_login" placeholder="Логин">
      <input type="password" name="admin_pass"  placeholder="Пароль">
      <button class="btn btn-purple" type="submit" style="width:100%;padding:12px;margin-top:8px">Войти</button>
    </form>
  </div>
</div>

<?php else: ?>
<div class="admin-header">
  <h1>Мулатка в пене — Админ-панель</h1>
  <a href="../index.html">← На сайт</a>
  <a href="?logout=1" style="margin-left:auto">Выйти</a>
</div>

<div class="admin-body">
  <nav class="sidebar">
    <h3>Таблицы</h3>
    <?php foreach ($TABLES as $t => $def): ?>
      <a href="?table=<?= $t ?>" class="<?= (!$currentView && $currentTable === $t) ? 'active' : '' ?>"><?= $t ?></a>
    <?php endforeach ?>
    <h3 style="margin-top:12px">Представления</h3>
    <?php 
    $db = getDB();
    try {
        $existingViews = $db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $existingViews = array();
    }
    foreach ($VIEWS as $v): 
        if (in_array($v, $existingViews)):
    ?>
      <a href="?view=<?= $v ?>" class="<?= $currentView === $v ? 'active' : '' ?>"><?= $v ?></a>
    <?php 
        endif;
    endforeach; 
    ?>
  </nav>

  <div class="main">
    <?php if ($msg): ?>
      <div class="msg <?= strpos($msg,'Ошибка') !== false ? 'err' : '' ?>"><?= e($msg) ?></div>
    <?php endif ?>

    <?php
    $db = getDB();
    
    function viewExists($db, $viewName) {
        try {
            $result = $db->query("SHOW FULL TABLES LIKE '$viewName'")->fetch();
            return $result !== false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    function safeViewQuery($db, $viewName) {
        if (!viewExists($db, $viewName)) {
            return null;
        }
        
        try {
            return $db->query("SELECT * FROM `$viewName`")->fetchAll();
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), '1449') !== false) {
                try {
                    $createSql = $db->query("SHOW CREATE VIEW `$viewName`")->fetch();
                    if ($createSql) {
                        $createStmt = $createSql['Create View'];
                        $newStmt = preg_replace(
                            '/DEFINER=`[^`]+`@`[^`]+`/i', 
                            'DEFINER=CURRENT_USER', 
                            $createStmt
                        );
                        $db->exec("DROP VIEW IF EXISTS `$viewName`");
                        $db->exec($newStmt);
                        return $db->query("SELECT * FROM `$viewName`")->fetchAll();
                    }
                } catch (Exception $e2) {
                    return [];
                }
            }
            if (strpos($e->getMessage(), '1146') !== false) {
                return null;
            }
            throw $e;
        }
    }

    if ($currentView && in_array($currentView, $VIEWS)):
      $rows = safeViewQuery($db, $currentView);
      
      if ($rows === null):
    ?>
    <div class="card">
      <h2><?= e($currentView) ?> <small style="font-size:13px;color:#e74c3c">(не найдено)</small></h2>
      <p style="color:#9060c0;margin-top:12px">⚠️ Представление "<?= e($currentView) ?>" не существует в базе данных.</p>
      <p style="color:#9060c0;margin-top:8px;font-size:13px">
        Создайте представление с помощью SQL запроса или выберите другое представление из списка.
      </p>
    </div>
    <?php
      elseif (count($rows) > 0):
    ?>
    <div class="card">
      <h2><?= e($currentView) ?> <small style="font-size:13px;color:#9060c0">(только просмотр)</small></h2>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><?php foreach (array_keys($rows[0]) as $c): ?><th><?= e($c) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($row as $v): ?><td title="<?= e($v) ?>"><?= e($v) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
      </table>
      </div>
    </div>
    <?php else: ?>
    <div class="card">
      <h2><?= e($currentView) ?> <small style="font-size:13px;color:#9060c0">(только просмотр)</small></h2>
      <p style="color:#9060c0;margin-top:12px">Нет данных в представлении</p>
    </div>
    <?php endif; ?>

    <?php
    elseif (!$currentView && isset($TABLES[$currentTable])):
      $def  = $TABLES[$currentTable];
      $pk   = $def['pk'];
      $cols = $def['cols'];
      $rows = $db->query("SELECT * FROM `$currentTable`")->fetchAll();
    ?>
    <div class="card">
      <h2><?= e($currentTable) ?></h2>
      <button class="btn btn-green btn-sm" onclick="openInsert()" style="margin-bottom:16px">+ Добавить запись</button>
      <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach ?>
            <th style="min-width:160px">Действия</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($cols as $c): ?><td title="<?= e($row[$c]) ?>"><?= e($row[$c]) ?></td><?php endforeach ?>
            <td>
              <button class="btn btn-purple btn-sm"
                onclick='openEdit(<?= htmlspecialchars(json_encode($row, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)'>
                Изменить
              </button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Удалить запись?')">
                <input type="hidden" name="crud_action" value="delete">
                <input type="hidden" name="crud_table"  value="<?= e($currentTable) ?>">
                <input type="hidden" name="pk_value"    value="<?= e($row[$pk]) ?>">
                <button class="btn btn-red btn-sm" type="submit">Удалить</button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
      </div>
    </div>

    <div class="modal-bg" id="modal-insert">
      <div class="modal">
        <h3>Добавить — <?= e($currentTable) ?></h3>
        <form method="POST">
          <input type="hidden" name="crud_action" value="insert">
          <input type="hidden" name="crud_table"  value="<?= e($currentTable) ?>">
          <div class="form-grid">
            <?php foreach ($cols as $c): if ($c === $pk) continue; ?>
            <div class="form-group">
              <label><?= e($c) ?></label>
              <?php if (in_array($c, array('review_text','description'))): ?>
                <textarea name="<?= e($c) ?>"></textarea>
              <?php else: ?>
                <input type="text" name="<?= e($c) ?>">
              <?php endif ?>
            </div>
            <?php endforeach ?>
          </div>
          <button class="btn btn-green" type="submit">Добавить</button>
          <button class="btn btn-purple" type="button" onclick="closeModals()" style="margin-left:8px">Отмена</button>
        </form>
      </div>
    </div>

    <div class="modal-bg" id="modal-edit">
      <div class="modal">
        <h3>Изменить — <?= e($currentTable) ?></h3>
        <form method="POST" id="edit-form">
          <input type="hidden" name="crud_action" value="update">
          <input type="hidden" name="crud_table"  value="<?= e($currentTable) ?>">
          <input type="hidden" name="pk_col"      value="<?= e($pk) ?>">
          <input type="hidden" name="pk_value"    id="edit-pk">
          <div class="form-grid" id="edit-fields"></div>
          <button class="btn btn-purple" type="submit">Сохранить</button>
          <button class="btn btn-purple" type="button" onclick="closeModals()" style="margin-left:8px">Отмена</button>
        </form>
      </div>
    </div>

    <script>
    var COLS = <?= json_encode(array_values(array_filter($cols, function($c) use ($pk){ return $c !== $pk; })), JSON_UNESCAPED_UNICODE) ?>;
    var PK   = <?= json_encode($pk) ?>;
    function openInsert()  { document.getElementById('modal-insert').classList.add('open'); }
    function closeModals() { document.querySelectorAll('.modal-bg').forEach(function(m){ m.classList.remove('open'); }); }
    function openEdit(row) {
      document.getElementById('edit-pk').value = row[PK];
      var html = '';
      COLS.forEach(function(c) {
        var val = row[c] !== null && row[c] !== undefined ? row[c] : '';
        var isTA = (c === 'review_text' || c === 'description');
        html += '<div class="form-group"><label>' + c + '</label>';
        if (isTA) {
          html += '<textarea name="' + c + '">' + esc(val) + '</textarea>';
        } else {
          html += '<input type="text" name="' + c + '" value="' + esc(val) + '">';
        }
        html += '</div>';
      });
      document.getElementById('edit-fields').innerHTML = html;
      document.getElementById('modal-edit').classList.add('open');
    }
    function esc(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    document.querySelectorAll('.modal-bg').forEach(function(bg){
      bg.addEventListener('click', function(e){ if (e.target === bg) closeModals(); });
    });
    </script>
    <?php endif ?>
  </div>
</div>
<?php endif ?>
</body>
</html>