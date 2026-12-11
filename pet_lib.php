<?php
// Shared helpers: pet form, contact links, adoption requests.

function pet_defaults() {
    return ['name'=>'','species'=>'','breed'=>'','gender'=>'','age'=>'','size'=>'','color'=>'','city'=>'',
            'description'=>'','vaccinated'=>0,'neutered'=>0,'good_with_kids'=>0,'health_notes'=>'',
            'contact_name'=>'','contact_phone'=>'','contact_email'=>''];
}

function valid_phone($p) {
    $p = (string)$p;
    $d = preg_replace('/\D+/', '', $p);
    return (bool)preg_match('/^[0-9+\-\s()]+$/', $p) && strlen($d) >= 7 && strlen($d) <= 15;
}

// Reads + validates the pet form. Returns cleaned values; fills $errors.
function pet_read_post(array $src, &$errors) {
    $errors = [];
    $v = pet_defaults();
    foreach (['name','species','breed','gender','age','size','color','city','description','health_notes','contact_name','contact_phone','contact_email'] as $k)
        $v[$k] = trim((string)($src[$k] ?? ''));
    foreach (['vaccinated','neutered','good_with_kids'] as $k) $v[$k] = !empty($src[$k]) ? 1 : 0;

    $max = ['name'=>100,'species'=>50,'breed'=>80,'age'=>30,'color'=>50,'city'=>100,'contact_name'=>100,'contact_phone'=>30,'contact_email'=>150];
    foreach ($max as $k => $m)
        if (mb_strlen($v[$k]) > $m) $errors[] = ucfirst(str_replace('_', ' ', $k)) . " is too long (max $m characters).";

    if ($v['name'] === '')    $errors[] = 'Pet name is required.';
    if ($v['species'] === '') $errors[] = 'Species is required.';
    if ($v['age'] === '')     $errors[] = 'Age is required.';
    if (!in_array($v['gender'], ['', 'Male', 'Female'], true))            $errors[] = 'Invalid gender.';
    if (!in_array($v['size'], ['', 'Small', 'Medium', 'Large'], true))    $errors[] = 'Invalid size.';
    if (mb_strlen($v['description']) < 10)   $errors[] = 'Please describe the pet (at least 10 characters).';
    if (mb_strlen($v['description']) > 2000) $errors[] = 'Description is too long (max 2000 characters).';
    if (mb_strlen($v['health_notes']) > 1000) $errors[] = 'Health notes are too long (max 1000 characters).';
    if ($v['contact_name'] === '')           $errors[] = 'Contact person name is required.';
    if (!valid_phone($v['contact_phone']))   $errors[] = 'Please enter a valid contact phone number.';
    if (!filter_var($v['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid contact email.';
    return $v;
}

// Renders the shared pet form fields (register + admin edit)
function pet_form_fields($v) {
    $opts = function ($cur, $list) {
        $h = '';
        foreach ($list as $val => $label) $h .= '<option value="' . e($val) . '"' . ((string)$cur === (string)$val ? ' selected' : '') . '>' . e($label) . '</option>';
        return $h;
    };
    $chk = function ($b) { return $b ? ' checked' : ''; };
?>
<h3 class="form-section">About the pet</h3>
<div class="form-grid">
  <label>Pet name * <input type="text" name="name" id="name" required maxlength="100" value="<?= e($v['name']) ?>"></label>
  <label>Species * <input type="text" name="species" id="species" required maxlength="50" placeholder="e.g. Dog, Cat" value="<?= e($v['species']) ?>"></label>
  <label>Breed <input type="text" name="breed" maxlength="80" placeholder="e.g. Beagle" value="<?= e($v['breed']) ?>"></label>
  <label>Gender <select name="gender"><?= $opts($v['gender'], [''=>'Not specified','Male'=>'Male','Female'=>'Female']) ?></select></label>
  <label>Age * <input type="text" name="age" id="age" required maxlength="30" placeholder="e.g. 2 years" value="<?= e($v['age']) ?>"></label>
  <label>Size <select name="size"><?= $opts($v['size'], [''=>'Not specified','Small'=>'Small','Medium'=>'Medium','Large'=>'Large']) ?></select></label>
  <label>Colour <input type="text" name="color" maxlength="50" placeholder="e.g. Brown and white" value="<?= e($v['color']) ?>"></label>
  <label>City / area <input type="text" name="city" maxlength="100" placeholder="e.g. Bengaluru" value="<?= e($v['city']) ?>"></label>
</div>
<label>Description * <textarea name="description" id="description" rows="5" required minlength="10" maxlength="2000" placeholder="Personality, habits, what the pet loves, why it needs a new home..."><?= e($v['description']) ?></textarea></label>

<h3 class="form-section">Health &amp; behaviour</h3>
<div class="check-row">
  <label class="check"><input type="checkbox" name="vaccinated" value="1"<?= $chk($v['vaccinated']) ?>> Vaccinated</label>
  <label class="check"><input type="checkbox" name="neutered" value="1"<?= $chk($v['neutered']) ?>> Neutered / spayed</label>
  <label class="check"><input type="checkbox" name="good_with_kids" value="1"<?= $chk($v['good_with_kids']) ?>> Good with kids</label>
</div>
<label>Health or care notes <textarea name="health_notes" rows="3" maxlength="1000" placeholder="Medical history, diet, special needs (optional)"><?= e($v['health_notes']) ?></textarea></label>

<h3 class="form-section">Contact details</h3>
<p class="muted">Adopters contact this person. These details are only shown to people who are logged in.</p>
<div class="form-grid">
  <label>Contact person * <input type="text" name="contact_name" required maxlength="100" value="<?= e($v['contact_name']) ?>"></label>
  <label>Phone / WhatsApp * <input type="text" name="contact_phone" required maxlength="30" placeholder="e.g. +91 98765 43210" value="<?= e($v['contact_phone']) ?>"></label>
  <label>Email * <input type="email" name="contact_email" required maxlength="150" value="<?= e($v['contact_email']) ?>"></label>
</div>
<?php
}

// Phone number in international digits (for wa.me links)
function phone_intl($phone) {
    $raw = trim((string)$phone);
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '') return '';
    if (strpos($raw, '+') === 0) return $d;
    if (strpos($d, '00') === 0) return substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '0') return DEFAULT_COUNTRY_CODE . substr($d, 1);
    if (strlen($d) === 10) return DEFAULT_COUNTRY_CODE . $d;
    return $d;
}

function adopt_message_text($pet, $user, $extra = '') {
    $t = "Hi " . $pet['contact_name'] . ", I'm " . $user['name'] . ". I'm interested in adopting " . $pet['name'] . " that I found on Pet Cuddle.";
    if ($extra !== '') $t .= "\n\n" . $extra;
    $reach = array_filter([$user['phone'] ?? '', $user['email'] ?? '']);
    if ($reach) $t .= "\n\nYou can reach me at " . implode(' / ', $reach) . '.';
    return $t;
}

// One-click contact links for the adopter
function contact_links($pet, $user, $extra = '') {
    $text  = adopt_message_text($pet, $user, $extra);
    $intl  = phone_intl($pet['contact_phone'] ?? '');
    $tel   = preg_replace('/[^0-9+]/', '', (string)($pet['contact_phone'] ?? ''));
    $email = (string)($pet['contact_email'] ?? '');
    return [
        'call'     => $tel !== '' ? 'tel:' . $tel : '',
        'whatsapp' => $intl !== '' ? 'https://wa.me/' . $intl . '?text=' . rawurlencode($text) : '',
        'email'    => filter_var($email, FILTER_VALIDATE_EMAIL)
                        ? 'mailto:' . $email . '?subject=' . rawurlencode('Adoption enquiry: ' . $pet['name']) . '&body=' . rawurlencode($text) : '',
    ];
}

function status_badge($s) {
    $map = ['pending'=>'Pending','approved'=>'Approved','declined'=>'Declined','cancelled'=>'Cancelled','available'=>'Available','adopted'=>'Adopted'];
    return '<span class="badge badge-' . e($s) . '">' . e($map[$s] ?? $s) . '</span>';
}

// Approve or decline an adoption request. Returns [bool ok, string message].
function request_decide($conn, $reqId, $decision, $actorId, $isAdmin) {
    $reqId = (int)$reqId;
    $conn->begin_transaction();

    $st = $conn->prepare('SELECT r.*, p.owner_id, p.status AS pet_status, p.contact_name, p.contact_phone, p.contact_email
                          FROM adoption_requests r JOIN pets p ON p.id = r.pet_id WHERE r.id = ? FOR UPDATE');
    $st->bind_param('i', $reqId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();

    if (!$r) { $conn->rollback(); return [false, 'Request not found.']; }
    if (!$isAdmin && (int)$r['owner_id'] !== (int)$actorId) { $conn->rollback(); return [false, 'You are not allowed to manage this request.']; }
    if ($r['status'] !== 'pending') { $conn->rollback(); return [false, 'This request was already ' . $r['status'] . '.']; }

    $petId = (int)$r['pet_id'];
    $ok = false;

    if ($decision === 'decline') {
        $u = $conn->prepare("UPDATE adoption_requests SET status = 'declined', decided_at = NOW() WHERE id = ?");
        $u->bind_param('i', $reqId);
        $ok = $u->execute();
    } else {
        if ($r['pet_status'] !== 'available') { $conn->rollback(); return [false, 'This pet is no longer available.']; }
        $a = $conn->prepare("UPDATE pets SET status = 'adopted' WHERE id = ?");
        $a->bind_param('i', $petId);
        $b = $conn->prepare("UPDATE adoption_requests SET status = 'approved', decided_at = NOW() WHERE id = ?");
        $b->bind_param('i', $reqId);
        $c = $conn->prepare("UPDATE adoption_requests SET status = 'declined', decided_at = NOW() WHERE pet_id = ? AND id <> ? AND status = 'pending'");
        $c->bind_param('ii', $petId, $reqId);
        $d = $conn->prepare("INSERT INTO adoption_records (pet_id, pet_name, adopter_ip, adopter_name, adopter_feedback) VALUES (?, ?, '', ?, '')");
        $d->bind_param('iss', $petId, $r['pet_name'], $r['requester_name']);
        $ok = $a->execute() && $b->execute() && $c->execute() && $d->execute();
    }

    if (!$ok) { $conn->rollback(); return [false, 'Something went wrong. Please try again.']; }
    $conn->commit();

    // Tell the adopter (email is optional; they also see the status in My Account)
    if ($decision === 'decline') {
        notify_email($r['requester_email'], 'Update on your adoption request for ' . $r['pet_name'],
            "Hi {$r['requester_name']},\n\nUnfortunately your request to adopt {$r['pet_name']} was not accepted this time. Please keep browsing Pet Cuddle, there are more pets waiting for a home.");
        return [true, 'Request declined.'];
    }
    notify_email($r['requester_email'], 'Your adoption request for ' . $r['pet_name'] . ' was approved!',
        "Hi {$r['requester_name']},\n\nGreat news! Your request to adopt {$r['pet_name']} was approved.\nContact {$r['contact_name']} on {$r['contact_phone']} / {$r['contact_email']} to arrange the handover.");
    return [true, 'Adoption approved. ' . $r['pet_name'] . ' is now marked as adopted.'];
}
