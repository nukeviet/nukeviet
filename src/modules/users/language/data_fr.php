<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_ADMIN')) {
    exit('Stop!!!');
}

/*
 * Dữ liệu mặc định (tiếng Pháp): Điều khoản sử dụng, Chính sách bảo mật và các mục đích xử lý dữ liệu
 * Bộ cài, admin khi cài module có dữ liệu mẫu hoặc khi thêm ngôn ngữ dữ liệu sẽ nạp file này sau khi đã tạo bảng
 * - Chạy sau action_mysql.php, lúc này bảng đã có cột {lang}_title, {lang}_content của ngôn ngữ $lang
 * - Site chưa có mục nào: tạo các mục, ghi nội dung trong file vào cột của ngôn ngữ $lang và phát hành phiên bản 1
 * - Site đã có mục (cài thêm ngôn ngữ): action_mysql.php đã chép bản dịch tiếng Anh, không có thì ngôn ngữ hiện tại.
 *   Nếu file đúng ngôn ngữ $lang thì ghi nội dung trong file đè lên bản chép đó ở các mục mặc định, mục đã sửa thì giữ nguyên
 * - code: terms, privacy là hai văn bản; mã khác là mục đích xử lý dữ liệu
 * - is_required: mục đích bắt buộc nằm trong ô đồng ý chung, mục đích không bắt buộc có ô riêng
 * - Biến có sẵn: $db, $db_config, $lang, $module_data
 */
$consent_data = [];
$consent_data[] = [
    'code' => 'terms',
    'title' => 'Conditions d’utilisation',
    'is_required' => 1,
    'content' => '<p align="center"> <strong><u>TERMES ET CONDITIONS GÉNÉRALES</u></strong></p><p> <strong>I. OBJET</strong></p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp; Les présentes conditions générales ont pour objet de fixer les règles d’utilisation de notre site par les utilisateurs enregistrés ou non.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp; Tout utilisateur s’engage à respecter ces conditions lors de chacune de ses visites sur notre site.</p><p> </p><p> <strong>II. CODE DE CONDUITE</strong></p><p> <strong>Utilisation du code confidentiel</strong></p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Les éléments d’identification (login et mot de passe) permettant à l’utilisateur enregistré de s’identifier et de se connecter à la partie privée du site sont personnels et confidentiels. Le mot de passe est modifiable en ligne par l&#039;utilisateur enregistré, notamment en cas de perte ou de vol du mot de passe.</p><p> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; L’utilisateur enregistré est entièrement responsable de l’utilisation des éléments d’identification le concernant. Il s’engage à conserver secret ses éléments d’identification et à ne pas les divulguer sous quelque forme que ce soit.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; En cas de perte ou de vol du login, l&#039;utilisateur enregistré devra se réinscrire.</p><p> <strong>Utilisation des rubriques</strong></p><p> L’utilisateur enregistré ou non s’engage à ne pas se servir de notre site pour :</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Téléch@rger, envoyer, transmettre par e-mail ou de toute autre manière tout contenu qui soit illégal, nuisible, menaçant, abusif, constitutif de harcèlement, diffamatoire, vulgaire, obscène, menaçant pour la vie privée d’autrui, haineux, raciste ou autrement répréhensible.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Porter atteinte d’une quelconque manière aux utilisateurs mineurs.</p><p> Nous nous réservons le droit de supprimer ou modifier tout contenu disponible via son site d’administration.</p><p> </p><p> <strong>III. PARTICIPATION EDITORIALE</strong></p><p> Tout utilisateur du site, enregistré ou non peut participer à la partie éditoriale du site en en remplissant les formulaire disponibles en ligne.</p><p> En remplissant ces formulaires, l’utilisateur garantit :</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Qu’il est bien l’auteur de la contribution proposée et qu’il est titulaire des droits d’auteur y afférent, ou qu&#039;il a l&#039;autorisation explicite de l&#039;auteur de la contribution de la diffuser sur notre site.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp; Qu’il nous autorise à diffuser, publier, reproduire cette contribution sur notre site et à l’intégrer dans sa base de données gratuitement.</p><p> </p><p> <strong>V. REGLES D’USAGE D’INTERNET</strong></p><p> Tout utilisateur du site déclare accepter les caractéristiques et les limites de l’internet et en particulier reconnaître :</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Qu’il est seul responsable de l’utilisation qu’il fait des informations présentes sur le site. En conséquence, nous ne saurions être tenue responsable de quelconques dommages directs ou indirects découlant de l’utilisation de ces informations.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Qu’il est seul responsable de l’utilisation du contenu des sites ayant un lien hypertexte avec notre site . Nous déclinons toute responsabilité quant à leur contenu.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Que la communication de ses éléments d’identification et d’une manière générale de toute information jugée par lui comme sensible ou confidentielle est faite à ses risques et périls.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Qu’il a connaissance de la nature de l’internet et en particulier de ses performances techniques et des temps de réponse pour consulter, interroger ou transférer des informations. Nous ne saurions être tenue responsable des dysfonctionnements du réseau internet.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Qu’il lui appartient de prendre toutes mesures appropriées de façon à protéger ses propres données et logiciels de la contamination par d’éventuels virus circulant à travers notre site. Nous ne pourrons être tenue responsable des dégâts éventuels subis.</p><p> </p><p> <strong>VI. RESPONSABILITE</strong></p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Alors même que nous s’efforcons que le contenu de notre site soit le plus fiable possible, nous ne pouvons donner aucune garantie quant à l’ensemble des informations présentes sur le site, qu’elles soient fournies par notre site, par ses partenaires ou par tout tiers, par l’envoi d’e-mails ou de toute autre forme de communication. De même, nous &nbsp;n’apportons aucune garantie quant à l’utilisation desdites informations.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Nous ne saurions en conséquence être tenu pour responsable du préjudice ou dommage pouvant résulter de l’utilisation des informations présentes sur notre site, ni d’erreurs ou omissions dans celles-ci. ous déclinons toute responsabilité en ce qui concerne les contenus des sites web édités par des tiers et accessibles depuis notre site par des liens hypertextes.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Concernant les sites marchands mentionnés dans les publicités affichées sur notre site ou dans n&#039;importe quelle rubrique du site, nous ne sommes nullement responsable des litiges qui pourraient survenir entre un site marchand et un utilisateur.</p><p> &nbsp;&nbsp;&nbsp; *&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; De même, si l’utilisateur contracte avec des annonceurs présents sur notre site, nous n’assumons aucune obligation ou responsabilité concernant la délivrance des produits et services proposés par ses partenaires commerciaux.</p><p> </p><p> <strong>VII. INFORMATIQUE ET LIBERTES</strong></p><p> L’utilisateur est informé que des informations nominatives le concernant sont collectée lors de sa consultation de notre site . Le traitement de ces informations est décrit dans notre politique de confidentialité.</p><p> L’utilisateur dispose d’un droit d’accès, de modification, de rectification et de suppression des données personnelles le concernant. Il doit exercer ce droit en adressant un courrier précisant les modifications demandées à l’administrateur de notre site.</p><p> Par l’accès à notre site, nous consons à l’utilisateur qui l’accepte, une licence d’utilisation pour les informations consultées sur notre site.</p><p> La licence confère à l’utilisateur un droit d’usage privé, non collectif et non exclusif sur les informations consultées. Elle comprend le droit de reproduire et/ou de stocker à des fins strictement personnelles.</p><p> Toute mise en réseau, toute rediffusion, sous quelque forme, même partielle, sont interdites.</p><p> Ce droit est personnel, il est réservé à l’usage exclusif et non collectif de l’utilisateur. Il n’est transmissible en aucune manière.</p><p> La violation de ces dispositions impératives soumet le contrevenant et toute personne responsable, aux peines civiles et pénales prévues par la loi.</p><p> <strong>IX. RECLAMATIONS</strong></p><p> Les réclamations afférentes à l&#039;inscription à notre site et à leurs conditions d’utilisation peuvent être formulées soit directement en ligne par courrier électronique, soit par courrier adressé à l’administrateur du site.</p><p> <strong>X. MODIFICATIONS</strong></p><p> Toute modification de ces conditions générales est publiée sur notre site sous la forme d’une nouvelle version avec sa date d’application. En cas de modification importante, nous vous demanderons d’accepter à nouveau les termes mis à jour.</p><p> <strong>XI. DISPOSITIONS GENERALES</strong></p><p> En cas de non respect ou de non acceptation de ces conditions générales, nous nous réservons le droit d&#039;exclure un utilisateur enregistré ou non de notre site .</p><p> Si l’une quelconque des stipulations des présentes conditions est tenue pour nulle et sans objet, elle sera réputée non écrite et n’entraînera pas la nullité des autres stipulations.</p>'
];
$consent_data[] = [
    'code' => 'privacy',
    'title' => 'Politique de confidentialité',
    'is_required' => 1,
    'content' => '<p>Cette politique explique comment nous collectons, conservons, protégeons et partageons vos données personnelles. Les finalités pour lesquelles vos données sont utilisées sont indiquées en annexe à la fin de cette politique.</p><h2>1. Collecte des informations</h2><p><strong>Collecte automatique.</strong> Comme la plupart des sites modernes, nous collectons votre adresse IP et des informations techniques standard (navigateur, pages consultées, appareil et réseau) afin d’assurer la sécurité du système.</p><p><strong>Informations fournies par vous.</strong> Les informations que vous nous fournissez lors de la création d’un compte ou d’une prise de contact sont conservées pour le suivi de votre demande.</p><p><strong>Cookies.</strong> Nous (ou les outils de statistiques fournis par nos partenaires) pouvons déposer des cookies sur votre appareil, par exemple pour mémoriser votre identifiant de connexion.</p><h2>2. Conservation et protection des informations</h2><p>Les informations collectées sont conservées dans notre base de données. Nous les protégeons par des mots de passe, un pare-feu, le chiffrement et d’autres mesures adaptées, et seules les personnes autorisées peuvent y accéder.</p><h2>3. Partage avec des tiers</h2><p>Nous ne partageons pas vos informations personnelles avec des tiers sans votre consentement, sauf obligation légale ou demande d’une autorité compétente.</p><h2>4. Vos droits</h2><ul><li>Consulter et modifier vos informations personnelles sur la page des paramètres du compte.</li><li>Demander la suppression de vos données personnelles sur la page Suppression des données personnelles.</li><li>Retirer votre consentement aux finalités facultatives, demander la limitation du traitement ou vous y opposer, et demander une copie de vos données en nous <a href="/contact/">contactant</a>.</li></ul><h2>5. Modification de la politique</h2><p>Cette politique peut évoluer. Chaque modification est publiée sous la forme d’une nouvelle version avec sa date d’application. En cas de modification importante, nous vous demanderons de l’accepter à nouveau.</p>'
];
$consent_data[] = [
    'code' => 'service',
    'title' => 'Fourniture et fonctionnement du service',
    'is_required' => 1,
    'content' => '<p>Les données que vous fournissez lors de l’inscription et de l’utilisation de votre compte servent à :</p><ul><li>Créer et gérer votre compte, fournir l’assistance et le service client.</li><li>Effectuer les paiements et envoyer les notifications liées aux transactions.</li><li>Traiter les réclamations et résoudre les incidents.</li><li>Prévenir les actes risqués, interdits ou illégaux et faire respecter les conditions d’utilisation.</li><li>Mesurer et améliorer les services, le contenu et la présentation du site.</li></ul>'
];

// Site chưa có mục nào thì tạo các mục mặc định và phát hành phiên bản 1 cho cả site
if (!$db->query('SELECT COUNT(*) FROM ' . $db_config['prefix'] . '_' . $module_data . '_consent')->fetchColumn()) {
    $consent_weight = 0;
    foreach ($consent_data as $consent_item) {
        $consent_is_doc = ($consent_item['code'] == 'terms' or $consent_item['code'] == 'privacy');
        $consent_id = $db->insert_id('INSERT INTO ' . $db_config['prefix'] . '_' . $module_data . '_consent (
            code, is_required, weight, status, version_id, add_time, edit_time, ' . $lang . '_title, ' . $lang . '_content
        ) VALUES (
            :code, ' . (int) $consent_item['is_required'] . ', ' . ($consent_is_doc ? 0 : ++$consent_weight) . ', 1, 0, ' . NV_CURRENTTIME . ', ' . NV_CURRENTTIME . ', :title, :content
        )', 'id', [
            'code' => $consent_item['code'],
            'title' => $consent_item['title'],
            'content' => $consent_item['content']
        ]);
        $consent_version_id = $db->insert_id('INSERT INTO ' . $db_config['prefix'] . '_' . $module_data . '_consent_version (
            consent_id, code, version, version_name, is_required, publish_time, admin_id, ' . $lang . '_title, ' . $lang . '_content
        ) SELECT
            id, code, 1, \'v1.0\', is_required, ' . NV_CURRENTTIME . ', 0, ' . $lang . '_title, ' . $lang . '_content
        FROM ' . $db_config['prefix'] . '_' . $module_data . '_consent WHERE id = ' . (int) $consent_id, 'id');
        $db->query('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent SET version_id = ' . (int) $consent_version_id . ' WHERE id = ' . (int) $consent_id);
    }
} elseif (basename(__FILE__) == 'data_' . $lang . '.php') {
    // Ngôn ngữ nguồn action_mysql.php đã chép sang, cách chọn giống action_mysql.php
    $consent_columns = $db->columns_array($db_config['prefix'] . '_' . $module_data . '_consent');
    unset($consent_columns[$lang . '_title']);
    $consent_source = isset($consent_columns['en_title']) ? 'en' : (isset($consent_columns[NV_LANG_DATA . '_title']) ? NV_LANG_DATA : substr((string) current(preg_grep('/^[a-z]{2}_title$/', array_keys($consent_columns))), 0, 2));

    // Chỉ ghi đè bản nháp và phiên bản đang áp dụng còn giống hệt bản chép từ ngôn ngữ nguồn
    if ($consent_source != '') {
        $sth_consent = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent SET
            ' . $lang . '_title = :title, ' . $lang . '_content = :content
        WHERE code = :code AND ' . $lang . '_title = ' . $consent_source . '_title AND ' . $lang . '_content = ' . $consent_source . '_content');
        $sth_version = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent_version v
            INNER JOIN ' . $db_config['prefix'] . '_' . $module_data . '_consent c ON c.version_id = v.id
        SET v.' . $lang . '_title = :title, v.' . $lang . '_content = :content
        WHERE c.code = :code AND v.' . $lang . '_title = v.' . $consent_source . '_title AND v.' . $lang . '_content = v.' . $consent_source . '_content');
        foreach ($consent_data as $consent_item) {
            foreach ([$sth_consent, $sth_version] as $sth) {
                $sth->bindValue(':title', $consent_item['title'], PDO::PARAM_STR);
                $sth->bindValue(':content', $consent_item['content'], PDO::PARAM_STR);
                $sth->bindValue(':code', $consent_item['code'], PDO::PARAM_STR);
                $sth->execute();
            }
        }
    }
}
