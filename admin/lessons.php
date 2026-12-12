<?php
/** إدارة الدروس والتمارين (العمليات 0.2) */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

$course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$course    = $course_id ? get_course($course_id, false) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_lesson'])) {
    csrf_check();
    $lid   = (int) (isset($_POST['lesson_id']) ? $_POST['lesson_id'] : 0);
    $cid   = (int) (isset($_POST['course_id']) ? $_POST['course_id'] : 0);
    $title = trim(isset($_POST['title']) ? $_POST['title'] : '');
    $sum   = trim(isset($_POST['summary']) ? $_POST['summary'] : '');
    $body  = isset($_POST['body']) ? $_POST['body'] : '';
    $dur   = (int) (isset($_POST['duration_minutes']) ? $_POST['duration_minutes'] : 10);
    $pos   = (int) (isset($_POST['position']) ? $_POST['position'] : 1);
    $video  = trim(isset($_POST['video_url']) ? $_POST['video_url'] : '');
    $ytRaw  = trim(isset($_POST['youtube_id']) ? $_POST['youtube_id'] : '');
    $ytId   = youtube_id_from_input($ytRaw);
    if ($ytRaw !== '' && $ytId === null) {
        set_flash('error', 'معرّف فيديو يوتيوب مش صحيح. الصقي اللينك كامل أو المعرّف (11 حرف).');
        redirect('lessons.php?course_id=' . $cid . ($lid ? '&edit=' . $lid : ''));
    }
    $now   = date('Y-m-d H:i:s');

    // رفع فيديو (اختياري)
    $videoPath = null;
    $uploadError = '';
    if (!empty($_FILES['video']['name'])) {
        $file = $_FILES['video'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = array('mp4', 'webm', 'ogg');

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'رفع الفيديو فشل (كود ' . (int) $file['error'] . ').';
        } elseif (!in_array($ext, $allowed, true)) {
            $uploadError = 'امتداد الفيديو مش مسموح. المسموح: mp4, webm, ogg.';
        } elseif ($file['size'] > (defined('VIDEO_MAX_MB') ? VIDEO_MAX_MB : 60) * 1024 * 1024) {
            $uploadError = 'حجم الفيديو أكبر من ' . (defined('VIDEO_MAX_MB') ? VIDEO_MAX_MB : 60) . ' ميجا.';
        } elseif (!is_dir(VIDEO_DIR) && !@mkdir(VIDEO_DIR, 0755, true)) {
            $uploadError = 'مش قادر أعمل مجلد الفيديوهات.';
        } else {
            $newName = 'lesson-' . ($lid ? $lid : 'new') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], VIDEO_DIR . '/' . $newName)) {
                $videoPath = $newName;
            } else {
                $uploadError = 'نقل الملف لمجلد الفيديوهات فشل.';
            }
        }
    }

    if ($cid && $title !== '' && $sum !== '' && trim($body) !== '' && $uploadError === '') {
        if ($lid) {
            $old = get_lesson($lid, false);
            if (isset($_POST['remove_video']) && $old && !empty($old['video_path'])) {
                @unlink(VIDEO_DIR . '/' . basename($old['video_path']));
                $stmt = db()->prepare('UPDATE lessons SET video_path = NULL WHERE id = ?');
                $stmt->execute(array($lid));
            }
            if ($videoPath) {
                if ($old && !empty($old['video_path'])) {
                    @unlink(VIDEO_DIR . '/' . basename($old['video_path']));
                }
                $stmt = db()->prepare('UPDATE lessons SET video_path = ? WHERE id = ?');
                $stmt->execute(array($videoPath, $lid));
            }
            $stmt = db()->prepare('UPDATE lessons SET course_id = ?, title = ?, summary = ?, body = ?, duration_minutes = ?, position = ?, video_url = ?, youtube_id = ?, updated_at = ? WHERE id = ?');
            $stmt->execute(array($cid, $title, $sum, $body, $dur, $pos, $video ?: null, $ytId, $now, $lid));
            set_flash('success', 'الدرس اتحدّث.');
        } else {
            $stmt = db()->prepare('INSERT INTO lessons (course_id, title, summary, video_url, video_path, youtube_id, body, duration_minutes, position, is_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
            $stmt->execute(array($cid, $title, $sum, $video ?: null, $videoPath, $ytId, $body, $dur, $pos, $now, $now));
            set_flash('success', 'الدرس الجديد اتضاف.');
        }
        redirect('lessons.php?course_id=' . $cid);
    }
    set_flash('error', $uploadError !== '' ? $uploadError : 'املأي العنوان والوصف والمحتوى.');
    redirect('lessons.php?course_id=' . $cid);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_lesson'])) {
    csrf_check();
    $stmt = db()->prepare('DELETE FROM lessons WHERE id = ?');
    $stmt->execute(array((int) $_POST['delete_lesson']));
    set_flash('success', 'الدرس اتحذف.');
    redirect('lessons.php?course_id=' . $course_id);
}

$edit    = isset($_GET['edit']) ? get_lesson((int) $_GET['edit'], false) : null;
$lessons = $course_id ? get_lessons($course_id, false) : get_lessons(0, false);
$courses = get_courses(false);

$base = '../'; $active = 'admin'; $page_title = 'إدارة الدروس';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div>
            <h1>الدروس</h1>
            <p><?php echo $course ? e($course['name']) : 'كل الدروس'; ?> · <?php echo count($lessons); ?> درس</p>
        </div>
        <a class="btn btn--ghost btn--sm" href="index.php">رجوع للكورسات</a>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>قائمة الدروس</h2></div>
        <table class="table">
            <thead><tr><th>#</th><th>الدرس</th><th class="table__hide-sm">الكورس</th><th class="table__hide-sm">المدة</th><th class="table__hide-sm">تمرين</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lessons as $lesson) { ?>
                <tr>
                    <td><?php echo (int) $lesson['position']; ?></td>
                    <td class="table__title"><a href="../lesson.php?id=<?php echo (int) $lesson['id']; ?>"><?php echo e($lesson['title']); ?></a></td>
                    <td class="table__hide-sm"><?php
                        foreach ($courses as $c) { if ((int) $c['id'] === (int) $lesson['course_id']) { echo e($c['name']); } }
                    ?></td>
                    <td class="table__hide-sm"><?php echo (int) $lesson['duration_minutes']; ?> د</td>
                    <td class="table__hide-sm"><?php echo count(get_exercises($lesson['id'])); ?></td>
                    <td>
                        <div class="table__actions">
                            <a class="link-btn" href="code-exercises.php?lesson_id=<?php echo (int) $lesson['id']; ?>">تمارين كود</a>
                            <a class="link-btn" href="lessons.php?course_id=<?php echo (int) $lesson['course_id']; ?>&edit=<?php echo (int) $lesson['id']; ?>">تعديل</a>
                            <form method="post" action="lessons.php?course_id=<?php echo (int) $lesson['course_id']; ?>" onsubmit="return confirm('حذف الدرس؟');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="delete_lesson" value="<?php echo (int) $lesson['id']; ?>">
                                <button class="link-btn link-btn--danger" type="submit">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?php echo $edit ? 'تعديل درس' : 'إضافة درس جديد'; ?></h2></div>
        <form class="admin-form" method="post" enctype="multipart/form-data" action="lessons.php?course_id=<?php echo (int) $course_id; ?>">
            <?php echo csrf_field(); ?>
            <?php if ($edit) { ?><input type="hidden" name="lesson_id" value="<?php echo (int) $edit['id']; ?>"><?php } ?>
            <div class="form-row">
                <div class="field">
                    <label for="course_id">الكورس</label>
                    <select id="course_id" name="course_id" required>
                        <?php foreach ($courses as $c) { ?>
                            <option value="<?php echo (int) $c['id']; ?>"<?php echo (($edit && (int) $edit['course_id'] === (int) $c['id']) || (!$edit && $course_id === (int) $c['id'])) ? ' selected' : ''; ?>><?php echo e($c['name']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="field">
                    <label for="position">ترتيب الدرس</label>
                    <input type="number" id="position" name="position" min="1" value="<?php echo $edit ? (int) $edit['position'] : count($lessons) + 1; ?>">
                </div>
            </div>
            <div class="field">
                <label for="title">عنوان الدرس</label>
                <input type="text" id="title" name="title" value="<?php echo $edit ? e($edit['title']) : ''; ?>" required>
            </div>
            <div class="field">
                <label for="summary">وصف قصير</label>
                <input type="text" id="summary" name="summary" value="<?php echo $edit ? e($edit['summary']) : ''; ?>" required>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="duration_minutes">المدة (دقايق)</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="600" value="<?php echo $edit ? (int) $edit['duration_minutes'] : 10; ?>">
                </div>
                <div class="field">
                    <label for="video_url">لينك الفيديو (اختياري)</label>
                    <input type="url" id="video_url" name="video_url" value="<?php echo $edit ? e($edit['video_url']) : ''; ?>" dir="ltr" placeholder="https://...">
                </div>
            </div>
            <div class="field">
                <label for="youtube_id">فيديو يوتيوب (اختياري)</label>
                <input type="text" id="youtube_id" name="youtube_id" value="<?php echo $edit ? e($edit['youtube_id']) : ''; ?>" dir="ltr" placeholder="https://www.youtube.com/watch?v=... أو المعرّف">
                <div class="hint">الصقي لينك يوتيوب كامل والسكربت هياخد المعرّف لوحده، أو اكتبي المعرّف (11 حرف). سيبيه فاضي عشان تمسحي الفيديو. الفيديو بيتعرض من youtube-nocookie.com.</div>
            </div>
            <div class="field">
                <label for="video">فيديو الدرس (اختياري)</label>
                <input type="file" id="video" name="video" accept="video/mp4,video/webm,video/ogg">
                <div class="hint">
                    مسموح mp4 أو webm أو ogg، وأقصى حجم <?php echo (int) (defined('VIDEO_MAX_MB') ? VIDEO_MAX_MB : 60); ?> ميجا.
                    <?php if ($edit && !empty($edit['video_path'])) { ?>
                        <br>فيه فيديو مرفوع بالفعل. <label style="display:inline-flex; gap:6px; align-items:center;"><input type="checkbox" name="remove_video" value="1" style="width:auto;"> احذفيه</label>
                    <?php } ?>
                </div>
            </div>

            <div class="field">
                <label for="body">محتوى الدرس (HTML)</label>
                <textarea id="body" name="body" required><?php echo $edit ? e($edit['body']) : ''; ?></textarea>
                <div class="hint">h2 للعناوين، p للفقرات، pre&gt;code لبلوك الكود، ul&gt;li للقوايم.</div>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit" name="save_lesson" value="1"><?php echo $edit ? 'حفظ التعديلات' : 'إضافة الدرس'; ?></button>
                <?php if ($edit) { ?><a class="btn btn--ghost" href="lessons.php?course_id=<?php echo (int) $course_id; ?>">إلغاء</a><?php } ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
