<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/inc/ui_kit.php";

$user_id = (int) $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    header("Location: ../login.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$holder = strtoupper(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));

/* ACTIVE CARDS */
$activeCards = [];

$cardsStmt = $conn->prepare("SELECT * FROM user_cards WHERE user_id = ? AND status = 'active'");
$cardsStmt->bind_param("i", $user_id);
$cardsStmt->execute();

$cardsRes = $cardsStmt->get_result();

while ($c = $cardsRes->fetch_assoc()) {
    $activeCards[] = $c;
}

$cardsStmt->close();

/* PENDING REQUEST */
$pendingCard = null;

$pendStmt = $conn->prepare("SELECT * FROM card_requests WHERE user_id = ? AND status = 'pending' LIMIT 1");
$pendStmt->bind_param("i", $user_id);
$pendStmt->execute();

$pendingCard = $pendStmt->get_result()->fetch_assoc();
$pendStmt->close();

/*
|--------------------------------------------------------------------------
| CARD DESIGNS
|--------------------------------------------------------------------------
*/
$designs = [
    'Visa'             => ['c1' => '#0b2a4a', 'c2' => '#1f5fa8', 'cat' => 'debit'],
    'MasterCard'       => ['c1' => '#1c1f2e', 'c2' => '#3b4263', 'cat' => 'debit'],
    'Verve'            => ['c1' => '#4b1d8f', 'c2' => '#2575fc', 'cat' => 'debit'],
    'Platinum Credit'  => ['c1' => '#3d4452', 'c2' => '#9aa5b5', 'cat' => 'credit'],
    'Gold Credit'      => ['c1' => '#7a4d00', 'c2' => '#d4a017', 'cat' => 'credit'],
    'Signature Credit' => ['c1' => '#101820', 'c2' => '#2c5364', 'cat' => 'credit']
];

$designLookup = [];

foreach ($designs as $name => $d) {
    $designLookup[strtolower($name)] = $d;
}

function cdNetwork($type) {

    switch (strtolower(trim((string)$type))) {

        case 'visa':
            return '<span class="cd-visa">VISA</span>';

        case 'mastercard':
            return '<span class="cd-mc"><i></i><i></i></span>';

        case 'verve':
            return '<span class="cd-verve">verve</span>';
    }

    return '<span class="cd-tier">' . bkEsc(strtoupper(trim(str_ireplace('Credit', '', (string)$type)))) . '</span>';
}

function cdExpiry($month, $year) {

    $month = str_pad(preg_replace('/\D/', '', (string)$month), 2, '0', STR_PAD_LEFT);
    $year = preg_replace('/\D/', '', (string)$year);

    if (strlen($year) === 4) {
        $year = substr($year, 2);
    }

    return $month . '/' . $year;
}

function cdCard($type, $category, array $design, $numberMasked, $numberFull, $holder, $expiry) {

    $chip = '<svg class="cd-chip" viewBox="0 0 50 38" aria-hidden="true"><defs><linearGradient id="gc" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6dc8b"/><stop offset="1" stop-color="#c79a2c"/></linearGradient></defs><rect width="50" height="38" rx="7" fill="url(#gc)"/><path d="M0 13h50M0 25h50M17 0v38M33 0v38" stroke="#a97d1d" stroke-opacity=".55" stroke-width="1.2" fill="none"/><rect x="17" y="13" width="16" height="12" rx="3" fill="none" stroke="#a97d1d" stroke-opacity=".6"/></svg>';

    $wave = '<svg class="cd-wave" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 7c2.2 2.9 2.2 7.1 0 10M12 5c3.3 4.3 3.3 9.7 0 14M16 3c4.4 5.8 4.4 12.2 0 18" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/></svg>';

    return '<div class="cd-card notranslate" translate="no" style="--c1:' . bkEsc($design['c1']) . ';--c2:' . bkEsc($design['c2']) . ';">'
        . '<div class="cd-top"><span class="cd-bank">SOUTHERN WELLS CREDIT UNION</span><span class="cd-cat">' . bkEsc(strtoupper($category)) . '</span></div>'
        . '<div class="cd-mid">' . $chip . $wave . '</div>'
        . '<div class="cd-number" data-mask="' . bkEsc($numberMasked) . '" data-full="' . bkEsc($numberFull) . '">' . bkEsc($numberMasked) . '</div>'
        . '<div class="cd-bottom">'
        . '<div class="cd-holder"><div class="cd-lbl">CARD HOLDER</div><div class="cd-val">' . bkEsc($holder) . '</div></div>'
        . '<div><div class="cd-lbl">VALID THRU</div><div class="cd-val">' . bkEsc($expiry) . '</div></div>'
        . '<div class="cd-net">' . cdNetwork($type) . '</div>'
        . '</div>'
        . '</div>';
}

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

bkStyles();
?>

<style>
/* ---------- THE CARD ---------- */

.cd-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 100%;
    max-width: 370px;
    min-height: 210px;
    aspect-ratio: 1.586 / 1;
    padding: 20px 22px 18px;
    overflow: hidden;
    border-radius: 20px;
    color: #fff;
    background: linear-gradient(135deg, var(--c1), var(--c2));
    box-shadow: 0 18px 40px rgba(16, 32, 60, .3);
    text-align: left;
}

.cd-card::before {
    content: "";
    position: absolute;
    top: -90px;
    right: -60px;
    width: 250px;
    height: 250px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
}

.cd-card::after {
    content: "";
    position: absolute;
    bottom: -120px;
    left: -70px;
    width: 270px;
    height: 270px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .07);
}

.cd-card > * {
    position: relative;
    z-index: 1;
}

.cd-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.cd-bank {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
}

.cd-cat {
    padding: 3px 10px;
    border: 1px solid rgba(255, 255, 255, .4);
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
}

.cd-mid {
    display: flex;
    align-items: center;
    gap: 14px;
}

.cd-chip {
    width: 46px;
    height: 35px;
}

.cd-wave {
    width: 26px;
    height: 26px;
    opacity: .9;
}

.cd-number {
    font-family: 'Courier New', Courier, monospace;
    font-size: clamp(16px, 4.8vw, 21px);
    font-weight: 700;
    letter-spacing: 2.5px;
    text-shadow: 0 1px 3px rgba(0, 0, 0, .4);
    white-space: nowrap;
}

.cd-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
}

.cd-holder {
    min-width: 0;
    flex: 1;
}

.cd-lbl {
    font-size: 8.5px;
    font-weight: 700;
    letter-spacing: 1px;
    opacity: .7;
}

.cd-val {
    margin-top: 2px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .6px;
    text-shadow: 0 1px 2px rgba(0, 0, 0, .35);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.cd-net {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    min-width: 54px;
}

.cd-visa {
    font-size: 24px;
    font-style: italic;
    font-weight: 900;
    letter-spacing: -1px;
}

.cd-mc {
    display: inline-flex;
}

.cd-mc i {
    display: block;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #eb001b;
}

.cd-mc i + i {
    margin-left: -11px;
    background: rgba(247, 158, 27, .92);
}

.cd-verve {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.5px;
}

.cd-tier {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.2px;
}

/* ---------- CARD ROWS ---------- */

.cd-row {
    display: flex;
    gap: 18px;
    padding: 6px 4px 14px;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
}

.cd-row::-webkit-scrollbar {
    display: none;
}

.cd-slot {
    flex: 0 0 min(88%, 370px);
    scroll-snap-align: center;
}

.cd-actions {
    display: flex;
    gap: 10px;
    margin-top: 12px;
}

.cd-actions button {
    flex: 1;
    min-height: 42px;
    border: 1.5px solid #cdd9e5;
    border-radius: 11px;
    background: #fff;
    color: var(--bk-navy);
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.cd-actions button:hover {
    background: #f3f7fb;
}

.cd-empty {
    padding: 34px 16px;
    text-align: center;
    color: var(--bk-muted);
    font-size: 14px;
}

.cd-empty i {
    display: block;
    margin-bottom: 10px;
    color: #b5c2cf;
    font-size: 38px;
}

.cd-section {
    margin-top: 22px;
}

/* ---------- REQUEST A CARD ---------- */

.cd-tabs {
    display: inline-flex;
    margin-bottom: 18px;
    padding: 4px;
    border-radius: 12px;
    background: #eef3f8;
}

.cd-tab {
    padding: 9px 26px;
    border: none;
    border-radius: 9px;
    background: transparent;
    color: #51647a;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.cd-tab.on {
    background: #fff;
    color: var(--bk-navy);
    box-shadow: 0 2px 8px rgba(20, 45, 75, .12);
}

.cd-pick {
    position: relative;
    flex: 0 0 min(88%, 370px);
    padding: 6px;
    border: 3px solid transparent;
    border-radius: 24px;
    background: transparent;
    scroll-snap-align: center;
    cursor: pointer;
    transition: transform .15s, border-color .15s;
}

.cd-pick[hidden] {
    display: none;
}

.cd-pick:hover {
    transform: translateY(-2px);
}

.cd-pick.sel {
    border-color: var(--bk-green);
}

.cd-pick.sel::after {
    content: "\2713";
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 3;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--bk-green);
    color: #fff;
    font-size: 15px;
    font-weight: 800;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .25);
}

.cd-pick-name {
    margin-top: 10px;
    color: var(--bk-navy-dark);
    font-size: 14px;
    font-weight: 800;
    text-align: center;
}

.cd-request {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 14px;
}

.cd-request span {
    color: var(--bk-muted);
    font-size: 13px;
}

#cdBanner {
    display: none;
}

#cdBanner.show {
    display: flex;
}

/* ---------- CONFIRM BOX ---------- */

.cd-overlay {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 2147483000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(10, 25, 45, .55);
    font-family: 'Inter', Arial, sans-serif;
}

.cd-overlay.show {
    display: flex;
}

.cd-modal {
    width: 100%;
    max-width: 400px;
    padding: 28px 24px 22px;
    border-radius: 18px;
    background: #fff;
    text-align: center;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
}

.cd-modal h2 {
    margin: 0 0 10px;
    color: #102e4d;
    font-size: 19px;
    font-weight: 800;
}

.cd-modal p {
    margin: 0 0 22px;
    color: #5b6b7d;
    font-size: 14px;
    line-height: 1.65;
}

.cd-modal-actions {
    display: flex;
    gap: 10px;
}

.cd-modal-actions button {
    flex: 1;
    min-height: 46px;
    border: none;
    border-radius: 12px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.cd-modal-actions .go {
    background: #173f68;
    color: #fff;
}

.cd-modal-actions .no {
    border: 1.5px solid #cdd9e5;
    background: #fff;
    color: #173f68;
}

@media (min-width: 768px) {

    .cd-row {
        flex-wrap: wrap;
        overflow: visible;
        scroll-snap-type: none;
    }

    .cd-slot,
    .cd-pick {
        flex: 0 0 370px;
    }
}

@media (max-width: 480px) {

    .cd-modal-actions {
        flex-direction: column-reverse;
    }
}
</style>

<div class="main" id="main">

<div class="bk">

    <div class="bk-head">

        <div>
            <h2>My Cards</h2>
            <p>View your cards and request a new one.</p>
        </div>

    </div>

    <?php if ($pendingCard): ?>
        <div class="bk-alert wait" role="status">
            <i class="bi bi-hourglass-split"></i>
            <span>
                Your card request is pending approval<?php echo !empty($pendingCard['card_type']) ? ' (' . bkEsc($pendingCard['card_type']) . ')' : ''; ?>.
                We will let you know as soon as it is reviewed.
            </span>
        </div>
    <?php endif; ?>

    <div class="bk-alert info" id="cdBanner" role="status"></div>

    <div class="bk-card">

        <h3 class="bk-card-title"><i class="bi bi-credit-card-2-front"></i> Your cards</h3>

        <?php if (count($activeCards) > 0): ?>

            <div class="cd-row">

                <?php foreach ($activeCards as $card): ?>

                    <?php
                    $type = trim((string)($card['card_type'] ?? ''));
                    $category = trim((string)($card['card_category'] ?? 'debit'));

                    $design = $designLookup[strtolower($type)] ?? ['c1' => '#173f68', 'c2' => '#2f7bb8'];

                    $digits = preg_replace('/\D/', '', (string)($card['card_number'] ?? ''));
                    $last4 = substr($digits, -4);

                    $masked = '•••• •••• •••• ' . $last4;
                    $full = trim(chunk_split($digits, 4, ' '));

                    $expiry = cdExpiry($card['expiry_month'] ?? '', $card['expiry_year'] ?? '');
                    ?>

                    <div class="cd-slot">

                        <?php echo cdCard($type, $category, $design, $masked, $full, $holder, $expiry); ?>

                        <div class="cd-actions">
                            <button type="button" class="cd-reveal">Show details</button>
                            <button type="button" class="cd-copy" data-number="<?php echo bkEsc($digits); ?>">Copy number</button>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="cd-empty">
                <i class="bi bi-credit-card"></i>
                <strong>You do not have an active card yet.</strong>
                <div>Choose a card below to make a request.</div>
            </div>

        <?php endif; ?>

    </div>

    <div class="bk-card cd-section">

        <h3 class="bk-card-title"><i class="bi bi-plus-circle"></i> Request a new card</h3>

        <div class="cd-tabs" role="tablist">
            <button type="button" class="cd-tab on" data-cat="debit">Debit</button>
            <button type="button" class="cd-tab" data-cat="credit">Credit</button>
        </div>

        <div class="cd-row" id="pickRow">

            <?php foreach ($designs as $name => $design): ?>

                <button
                    type="button"
                    class="cd-pick"
                    data-name="<?php echo bkEsc($name); ?>"
                    data-cat="<?php echo bkEsc($design['cat']); ?>"
                    <?php echo ($design['cat'] === 'debit') ? '' : 'hidden'; ?>
                >
                    <?php echo cdCard($name, $design['cat'], $design, '•••• •••• •••• ••••', '', $holder, '••/••'); ?>
                    <div class="cd-pick-name"><?php echo bkEsc($name); ?></div>
                </button>

            <?php endforeach; ?>

        </div>

        <div class="cd-request">
            <span id="pickHint">Tap a card to select it.</span>
            <button type="button" class="bk-btn" id="requestBtn" disabled>Request selected card</button>
        </div>

    </div>

</div>

</div>

<div class="cd-overlay" id="cdModal">

    <div class="cd-modal" role="dialog" aria-modal="true" aria-labelledby="cdModalTitle">

        <h2 id="cdModalTitle">Request this card?</h2>

        <p id="cdModalText">Our team will review your request.</p>

        <div class="cd-modal-actions">
            <button type="button" class="no" id="cdCancel">Not now</button>
            <button type="button" class="go" id="cdConfirm">Yes, request</button>
        </div>

    </div>

</div>

<script>
document.title = "My Cards | Finnet Credit Union";

(function () {

    /* ---------- show / hide and copy for your own cards ---------- */

    document.querySelectorAll(".cd-slot").forEach(function (slot) {

        var number = slot.querySelector(".cd-number");
        var reveal = slot.querySelector(".cd-reveal");
        var copy = slot.querySelector(".cd-copy");

        reveal.addEventListener("click", function () {

            var showing = reveal.getAttribute("data-on") === "1";

            number.textContent = showing
                ? number.getAttribute("data-mask")
                : number.getAttribute("data-full");

            reveal.setAttribute("data-on", showing ? "0" : "1");
            reveal.textContent = showing ? "Show details" : "Hide details";
        });

        copy.addEventListener("click", function () {

            var text = copy.getAttribute("data-number") || "";

            function done() {

                copy.textContent = "Copied";

                setTimeout(function () {
                    copy.textContent = "Copy number";
                }, 1600);
            }

            if (navigator.clipboard && window.isSecureContext) {

                navigator.clipboard.writeText(text).then(done);

            } else {

                var temp = document.createElement("textarea");

                temp.value = text;
                temp.style.position = "fixed";
                temp.style.opacity = "0";

                document.body.appendChild(temp);
                temp.select();

                try {
                    document.execCommand("copy");
                    done();
                } catch (e) {}

                document.body.removeChild(temp);
            }
        });
    });

    /* ---------- debit / credit tabs ---------- */

    var tabs = document.querySelectorAll(".cd-tab");
    var picks = document.querySelectorAll(".cd-pick");
    var requestBtn = document.getElementById("requestBtn");
    var hint = document.getElementById("pickHint");

    var selected = null;

    function clearSelection() {

        selected = null;

        picks.forEach(function (pick) {
            pick.classList.remove("sel");
        });

        requestBtn.disabled = true;
    }

    tabs.forEach(function (tab) {

        tab.addEventListener("click", function () {

            var cat = tab.getAttribute("data-cat");

            tabs.forEach(function (t) {
                t.classList.toggle("on", t === tab);
            });

            picks.forEach(function (pick) {
                pick.hidden = pick.getAttribute("data-cat") !== cat;
            });

            clearSelection();

            hint.textContent = "Tap a card to select it.";
        });
    });

    picks.forEach(function (pick) {

        pick.addEventListener("click", function () {

            picks.forEach(function (p) {
                p.classList.remove("sel");
            });

            pick.classList.add("sel");

            selected = {
                name: pick.getAttribute("data-name"),
                cat: pick.getAttribute("data-cat")
            };

            requestBtn.disabled = false;
            hint.textContent = "Selected: " + selected.name;
        });
    });

    /* ---------- confirm and send the request ---------- */

    var modal = document.getElementById("cdModal");
    var banner = document.getElementById("cdBanner");

    document.body.appendChild(modal);

    function showBanner(message, kind) {

        banner.className = "bk-alert " + kind + " show";
        banner.textContent = message;

        banner.scrollIntoView({ behavior: "smooth", block: "center" });
    }

    requestBtn.addEventListener("click", function () {

        if (!selected) {
            return;
        }

        document.getElementById("cdModalText").textContent =
            "You are requesting a " + selected.name + " " + selected.cat +
            " card. Our team will review your request.";

        modal.classList.add("show");
    });

    document.getElementById("cdCancel").addEventListener("click", function () {
        modal.classList.remove("show");
    });

    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            modal.classList.remove("show");
        }
    });

    document.getElementById("cdConfirm").addEventListener("click", function () {

        var confirmBtn = this;

        if (!selected) {
            return;
        }

        confirmBtn.disabled = true;

        fetch("process/request_card.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "card_type=" + encodeURIComponent(selected.name) +
                  "&card_category=" + encodeURIComponent(selected.cat)
        })
        .then(function (response) { return response.json(); })
        .then(function (data) {

            modal.classList.remove("show");
            confirmBtn.disabled = false;

            showBanner(
                data && data.message ? data.message : "Your card request was sent.",
                "ok"
            );

            clearSelection();

            setTimeout(function () {
                window.location.reload();
            }, 2600);
        })
        .catch(function () {

            modal.classList.remove("show");
            confirmBtn.disabled = false;

            showBanner("We could not send your request right now. Please try again.", "bad");
        });
    });

})();
</script>

<?php
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>