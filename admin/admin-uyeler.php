<?php
session_start();

require_once __DIR__ . "/admin-dil.php";

if (!isset($_SESSION["admin"])) {
    header("Location: admin-giris.php");
    exit();
}

require_once __DIR__ . "/../baglanti.php";

require_once __DIR__ . '/../final-ortak.php';
function guvenli($deger)
{
    return htmlspecialchars(
        (string) $deger,
        ENT_QUOTES,
        "UTF-8"
    );
}

$arama = is_string($_GET["arama"] ?? null)
    ? trim($_GET["arama"])
    : "";

$sql = "SELECT id, ad_soyad, email, telefon, profil_fotografi, EXISTS(SELECT 1 FROM aris_uye_engel e WHERE e.uye_id=uyeler.id) AS engelli
        FROM uyeler
        WHERE (? = ''
            OR LOCATE(?, ad_soyad) > 0
            OR LOCATE(?, email) > 0)
        ORDER BY id ASC";

$stmt = mysqli_prepare($baglanti, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $arama,
    $arama,
    $arama
);

mysqli_stmt_execute($stmt);

$uyeler = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="<?= admin_h($admin_dil) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= admin_h(admin_t("Üye Yönetimi | Admin Paneli")) ?>
    </title>

    <link rel="stylesheet" href="admin-style.css?v=20261102">

    <style>
        .uye-arama {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 14px;
        }

        .uye-arama-alani {
            flex: 1 1 260px;
            min-width: 0;
        }

        .uye-arama label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .uye-arama input {
            box-sizing: border-box;
            width: 100%;
            padding: 13px;
            border: 1px solid #ded6c6;
            border-radius: 8px;
            background: #fffdf8;
            color: #284b32;
            font: inherit;
        }

        .uye-arama button,
        .uye-arama .filtre-temizle,
        .uye-detay-buton {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid #426b46;
            border-radius: 8px;
            background: #426b46;
            color: white;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .uye-arama .filtre-temizle {
            background: #e6eddf;
            border-color: #e6eddf;
            color: #284b32;
        }

        .uye-detay-buton {
            font-size: 13px;
            white-space: nowrap;
        }

        .uye-detay-buton:hover,
        .uye-arama button:hover {
            background: #284b32;
        }

        .tablo-alani {
            overflow-x: auto;
        }

        .tablo-alani table {
            width: 100%;
            border-collapse: collapse;
        }

        .tablo-alani th,
        .tablo-alani td {
            padding: 15px;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid #e5dfd2;
        }

        .tablo-alani th {
            background: #e6eddf;
            color: #284b32;
        }

        .tablo-alani td {
            background: #fffdf8;
        }

        .uye-arama input:focus-visible,
        .uye-arama button:focus-visible,
        .uye-arama a:focus-visible,
        .uye-detay-buton:focus-visible {
            outline: 2px solid #426b46;
            outline-offset: 3px;
        }
        .uye-islemler{display:flex;gap:7px;flex-wrap:wrap;align-items:center}.uye-islemler form{margin:0}.uye-durum{display:inline-block;padding:5px 9px;border-radius:20px;background:#e6eddf;color:#284b32;font-size:12px}.uye-durum.engelli{background:#f8e6e3;color:#963b32}.uye-engel{border:1px solid #c88d85;background:#fff5f3;color:#963b32;border-radius:8px;padding:10px;cursor:pointer;font:inherit;font-size:13px}.uye-engel.ac{background:#e6eddf;color:#284b32;border-color:#a9bda5}.uye-onay{border:1px solid #d6dfce;border-radius:14px;padding:24px;max-width:420px;width:85%;background:#fffdf8;color:#284b32}.uye-onay::backdrop{background:#17251b80}.uye-onay textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #c5cbbf;border-radius:8px;margin:10px 0}.uye-onay button{margin-right:8px}
    </style>
<link rel="stylesheet" href="../site-ust.css?v=20261102-1">
<link rel="stylesheet" href="admin-ust.css?v=20261102-1">
</head>

<body>

<?php require __DIR__ . "/admin-menu.php"; ?>

<main class="icerik">

    <h2><?= admin_h(admin_t("Kayıtlı Üyeler")) ?></h2><?php af_flash(); ?>

    <section class="kart">

        <form
            action="admin-uyeler.php"
            method="GET"
            class="uye-arama"
        >
            <div class="uye-arama-alani">
                <label for="arama">
                    <?= admin_h(admin_t("Üye Ara")) ?>
                </label>

                <input
                    type="search"
                    id="arama"
                    name="arama"
                    placeholder="<?= admin_h(admin_t('Ad soyad veya e-posta yazınız...')) ?>"
                    value="<?= guvenli($arama) ?>"
                >
            </div>

            <button type="submit">
                <?= admin_h(admin_t("Ara")) ?>
            </button>

            <a href="admin-uyeler.php" class="filtre-temizle">
                <?= admin_h(admin_t("Temizle")) ?>
            </a>
        </form>

        <p>
            <?= admin_h(admin_t("Bulunan üye sayısı:")) ?>
            <strong><?= mysqli_num_rows($uyeler) ?></strong>
        </p>

    </section>

    <div class="tablo-alani">
        <table>
            <thead>
                <tr>
                    <th scope="col">
                        <?= admin_h(admin_t("Üye ID")) ?>
                    </th>

                    <th scope="col">
                        <?= admin_h(admin_t("Ad Soyad")) ?>
                    </th>

                    <th scope="col">
                        <?= admin_h(admin_t("E-posta")) ?>
                    </th>

                    <th scope="col">
                        <?= admin_h(admin_t("Telefon")) ?>
                    </th>

                    <th scope="col">
                        <?= $admin_dil === "en" ? "Status" : "Durum" ?></th><th scope="col"><?= admin_h(admin_t("İşlem")) ?>
                    </th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($uyeler) === 0): ?>

                    <tr>
                        <td colspan="6">
                            <?= admin_h(admin_t(
                                $arama !== ""
                                    ? "Aramanıza uygun üye bulunamadı."
                                    : "Henüz kayıtlı üye bulunmuyor."
                            )) ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php while ($uye = mysqli_fetch_assoc($uyeler)): ?>

                        <tr>
                            <td>
                                <?= (int) $uye["id"] ?>
                            </td>

                            <td>
                                <span aria-hidden="true" style="display:inline-flex;width:44px;height:44px;align-items:center;justify-content:center;vertical-align:middle;overflow:hidden;border-radius:50%;background:#e6eddf;color:#284b32;font-weight:bold;margin-right:8px">
                                    <?php if (!empty($uye["profil_fotografi"])): ?>
                                        <img src="../<?= guvenli($uye["profil_fotografi"]) ?>" alt="" width="44" height="44" style="width:100%;height:100%;object-fit:cover">
                                    <?php else: ?>
                                        <?= guvenli(preg_match('/^./u', trim((string) $uye["ad_soyad"]), $harf) ? $harf[0] : "?") ?>
                                    <?php endif; ?>
                                </span>
                                <?= guvenli($uye["ad_soyad"] ?? "") ?>
                            </td>

                            <td>
                                <?= guvenli($uye["email"] ?? "") ?>
                            </td>

                            <td>
                                <?= guvenli($uye["telefon"] ?? "") ?>
                            </td>

                            <td><span class="uye-durum <?= $uye['engelli']?'engelli':'' ?>"><?= $uye['engelli'] ? ($admin_dil==='en'?'Blocked':'Engelli') : ($admin_dil==='en'?'Active':'Aktif') ?></span></td>
                            <td><div class="uye-islemler">
                                <a
                                    href="admin-uye-detay.php?id=<?= (int) $uye['id'] ?>"
                                    class="uye-detay-buton"
                                >
                                    <?= admin_h(admin_t("Detayları Gör")) ?>
                                </a>
                                <button type="button" class="uye-engel <?= $uye['engelli']?'ac':'' ?>" data-id="<?= (int)$uye['id'] ?>" data-name="<?= guvenli($uye['ad_soyad']) ?>" data-action="<?= $uye['engelli']?'unblock':'block' ?>"><?= $uye['engelli']?($admin_dil==='en'?'Unblock':'Engeli kaldır'):($admin_dil==='en'?'Block':'Engelle') ?></button></div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

<dialog class="uye-onay" id="uye-onay"><form method="post" action="admin-uye-engel.php"><h3 id="onay-baslik"></h3><p id="onay-metin"></p><input type="hidden" name="token" value="<?= guvenli(af_token()) ?>"><input type="hidden" name="id" id="onay-id"><input type="hidden" name="action" id="onay-action"><input type="hidden" name="arama" value="<?= guvenli($arama) ?>"><label id="neden-label"><?= $admin_dil==='en'?'Reason':'Engelleme nedeni' ?><textarea name="neden" id="onay-neden" maxlength="300" rows="3"></textarea></label><button class="uye-detay-buton" type="submit"><?= $admin_dil==='en'?'Confirm':'Onayla' ?></button><button class="uye-engel ac" type="button" id="onay-vazgec"><?= $admin_dil==='en'?'Cancel':'Vazgeç' ?></button></form></dialog>
<script>const dlg=document.getElementById('uye-onay'), en=<?= $admin_dil==='en'?'true':'false' ?>;document.querySelectorAll('button[data-action]').forEach(b=>b.addEventListener('click',()=>{const block=b.dataset.action==='block';document.getElementById('onay-id').value=b.dataset.id;document.getElementById('onay-action').value=b.dataset.action;document.getElementById('onay-baslik').textContent=block?(en?'Block member':'Üyeyi engelle'):(en?'Unblock member':'Engeli kaldır');document.getElementById('onay-metin').textContent=b.dataset.name+' — '+(block?(en?'Are you sure you want to block this member?':'Bu üyeyi engellemek istediğinize emin misiniz?'):(en?'Are you sure you want to unblock this member?':'Bu üyenin engelini kaldırmak istediğinize emin misiniz?'));const n=document.getElementById('onay-neden');n.value='';n.required=block;document.getElementById('neden-label').hidden=!block;dlg.showModal();}));document.getElementById('onay-vazgec').onclick=()=>dlg.close();</script>
</main>

<?php require __DIR__ . "/admin-footer.php"; ?>
</body>
</html>

<?php mysqli_stmt_close($stmt); ?>