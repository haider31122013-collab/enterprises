<?php
declare(strict_types=1);

/**
 * Default values for site_settings so the storefront always renders cleanly even before migration runs.
 */
function default_site_settings(): array
{
    return [
        // Branding & Global
        'site_name' => 'Resources Enterprises',
        'header_tagline' => 'Kitchen knives from Wazirabad, Pakistan',
        'title_suffix' => 'Resources Enterprises',
        'footer_brand_heading' => 'Resources Enterprises',
        'footer_brand_description' => 'Resources Enterprises connects buyers with kitchen knife makers in Wazirabad, Punjab, Pakistan, supplying chef, utility, paring and steak knives with clear specifications.',
        'footer_head_office' => '',
        'footer_sourcing_office' => 'Wazirabad, Punjab, Pakistan',
        'footer_phone' => '0316 4169611',
        'footer_whatsapp' => '+92 316 4169611',
        'footer_email' => 'resourceent.operations@gmail.com',
        'footer_business_hours' => 'Monday — Saturday | 9:00 AM — 6:00 PM (PKT)',
        'footer_legal_line' => '© ' . date('Y') . ' Resources Enterprises.',
        'footer_registration_note' => 'Supplying kitchen knives and cutting tools from Wazirabad, Punjab, Pakistan.',

        // Feature toggles
        'show_customer_accounts' => '1',
        'require_email_verification' => '0',
        'show_testimonials' => '0',
        'show_product_reviews' => '1',
        'show_quote_currency_note' => '1',
        'quote_currency_note_text' => 'For USD or GBP pricing and shipping, request a quote.',
        'cart_button_label' => 'Add to cart',

        // Social media (empty = hidden automatically per DEV-T11)
        'social_instagram' => 'https://www.instagram.com/resource_enterprises_official?igsh=MXU1Zm5ua2lvMmI3bg==',
        'social_threads' => 'https://www.threads.com/@resource_enterprises_official',
        'social_tiktok' => 'https://www.tiktok.com/@resource_enterprises_off?_r=1&_t=ZS-95YObJbRoG8',
        'social_facebook' => 'https://www.facebook.com/share/1CEEnBXnXw/',
        'social_linkedin' => 'https://www.linkedin.com/company/resources-ent/',
        'social_whatsapp' => 'https://wa.me/923164169611',

        // Homepage content
        'home_seo_title' => 'Kitchen Knives from Wazirabad, Pakistan | Resources Enterprises',
        'home_seo_desc' => 'Chef, santoku and steak knives from Wazirabad, Pakistan. Clear specifications on every product and direct quotes for bulk orders.',
        'home_hero_h1' => 'Kitchen knives from Wazirabad, Pakistan',
        'home_hero_tagline' => 'Kitchen knives from Wazirabad, Pakistan',
        'home_hero_intro' => 'A focused, clearly described range of kitchen knives and cutting tools from Wazirabad. Every product page shares dimensions, materials, and exactly what is included.',
        'home_hero_cta1_text' => 'Shop kitchen knives',
        'home_hero_cta1_url' => 'kitchen-knives',
        'home_hero_cta2_text' => 'Request a bulk quote',
        'home_hero_cta2_url' => 'corporate-orders.php',
        'home_show_why_section' => '1',
        'home_why_eyebrow' => 'Origin & Craft',
        'home_why_heading' => 'Why buy from Wazirabad',
        'home_why_text' => 'Wazirabad in Punjab has a long tradition of knife making and is one of Pakistan\'s primary centres of cutlery manufacturing. Resources Enterprises works directly with local knife makers, inspecting samples and confirming details before any product is offered for sale.',
        'home_why_image' => '',
        'home_why_image_alt' => 'Knife workshop in Wazirabad, Pakistan',
        'home_show_legacy_sections' => '0',
        'home_empty_featured_text' => 'Our kitchen knife catalogue is currently being updated. Message us on WhatsApp or request a bulk quote for immediate pricing and availability.',
        'home_bulk_eyebrow' => 'B2B & Gifting',
        'home_bulk_heading' => 'Corporate and bulk orders',
        'home_bulk_text' => 'We supply kitchen knives for companies, hotels, restaurants, culinary schools, and gifting programs.',
        'home_bulk_cta_text' => 'Request a bulk quote',
        'home_faqs_json' => json_encode([
            [
                'q' => 'How do I place an order?',
                'a' => 'Add items to your cart and complete checkout directly on the website. For bulk, hospitality, or custom engraving enquiries, use the Corporate Orders page or message us on WhatsApp.',
            ],
            [
                'q' => 'Where are your knives made?',
                'a' => 'Our kitchen knives are crafted and sourced in Wazirabad, Punjab, Pakistan — a dedicated hub for cutlery manufacturing. Each product page lists confirmed materials, measurements, and contents.',
            ],
            [
                'q' => 'Do you deliver across Pakistan and internationally?',
                'a' => 'Yes. We deliver nationwide across Pakistan and arrange international sample and bulk shipments. Delivery schedules and destination customs duties are explained on our Shipping page.',
            ],
            [
                'q' => 'Can I order custom quantities or laser engraving?',
                'a' => 'Yes. Custom logo engraving, branded presentation packaging, and bespoke knife sets are available for businesses, restaurants, hotels, and gifting. Share your required quantity on our Corporate Orders page for a quote.',
            ],
            [
                'q' => 'What is your return policy?',
                'a' => 'If an item arrives faulty, damaged in transit, or incorrect, contact us promptly with your order number and photos for a replacement or refund. Full policy details are on our Returns page.',
            ],
        ], JSON_UNESCAPED_UNICODE),

        // About Page (4.3)
        'about_seo_title' => 'About Resources Enterprises | Wazirabad, Pakistan',
        'about_seo_desc' => 'Who we are, how we work with knife makers in Wazirabad, and how we support buyers.',
        'about_h1' => 'About Resources Enterprises',
        'about_opening' => 'Resources Enterprises connects buyers with the kitchen knife makers of Wazirabad, Punjab, Pakistan, and supplies kitchen knives and cutting tools to customers in Pakistan and abroad.',
        'about_legal_note' => 'Operating from Wazirabad, Punjab, Pakistan — serving residential kitchens, hotels, restaurants, culinary schools, and corporate gifting buyers.',
        'about_how_we_work' => 'We keep our range focused on purpose. A product is listed only when we have reviewed a sample, confirmed its specifications, and can supply it consistently.',
        'about_specifications' => 'We publish clear, practical product details without exaggerated claims, so buyers know exactly what arrives in every box.',
        'about_communication' => 'We answer every customer and trade enquiry directly by WhatsApp and email — typically within one working day.',
        'about_mission' => 'To make reliable kitchen knives from Wazirabad straightforward to order, with transparent product details, honest pricing, and fair support.',
        'about_image' => '',
        'about_image_alt' => 'Resources Enterprises knife workshop in Wazirabad, Pakistan',

        // Corporate Orders Page (4.6)
        'corp_seo_title' => 'Corporate and Bulk Knife Orders | Resources Enterprises',
        'corp_seo_desc' => 'Bulk and engraved kitchen knife orders for companies, hotels and gifting. Send your quantity for a quote.',
        'corp_h1' => 'Corporate and bulk orders',
        'corp_intro' => 'We supply kitchen knives for companies, hotels, restaurants, culinary schools, and gifting programs.',
        'corp_options' => 'Custom blade or handle engraving, branded presentation packaging, and bespoke multi-piece kitchen knife sets tailored to your order.',
        'corp_moq' => 'Flexible depending on the knife model and customisation scope — share your target quantity below for an exact quotation.',
        'corp_lead_time' => 'Confirmed upon quotation based on order quantity, finishing, and any custom engraving work.',
        'corp_reply_time' => 'one working day',
        'corp_recipient_email' => 'resourceent.operations@gmail.com',
        'corp_success_msg' => 'Thank you. We have received your bulk quote request and will reply within one working day.',

        // Contact Page (4.8)
        'contact_seo_title' => 'Contact Resources Enterprises | Wazirabad, Pakistan',
        'contact_seo_desc' => 'Send an enquiry, order request or bulk quote. We reply on WhatsApp or email.',
        'contact_h1' => 'Contact us',
        'contact_intro' => 'Send us a question, product enquiry, or bulk quote request. We reply on WhatsApp or email within one working day.',

        // Shipping, Returns, Terms, Privacy (4.9)
        'shipping_seo_title' => 'Shipping Information | Resources Enterprises',
        'shipping_seo_desc' => 'Domestic and international delivery timelines, tracking, and destination customs guidance.',
        'shipping_updated_date' => date('F j, Y'),
        'shipping_content' => '<p><strong>Domestic &amp; International Delivery:</strong> We dispatch orders nationwide across Pakistan and coordinate courier or air-freight delivery for international sample and bulk orders upon confirmation.</p><p><strong>Dispatch &amp; Tracking:</strong> Once an order is dispatched, tracking details are shared via email or WhatsApp. Shipping charges depend on parcel weight, destination, and selected courier service.</p><p><strong>Import duties and taxes:</strong> International orders may be subject to import duties, VAT, or customs fees in the destination country. These charges are set by local customs authorities, are not included in our product prices, and are paid by the buyer.</p><p><strong>Damaged in transit:</strong> If a parcel arrives damaged, please contact us within 48 hours with clear photos of the item and outer packaging so we can assist promptly.</p>',

        'returns_seo_title' => 'Returns and Refund Policy | Resources Enterprises',
        'returns_seo_desc' => 'How to start a return, what is covered, and how refunds are processed.',
        'returns_updated_date' => date('F j, Y'),
        'returns_content' => '<p><strong>Faulty or damaged items:</strong> Contact us with your order number and clear photos by email or WhatsApp. We will review promptly and arrange a replacement or refund.</p><p><strong>Wrong item received:</strong> If an incorrect item is delivered, we will replace it at our cost.</p><p><strong>Custom and engraved items:</strong> Custom-engraved or bespoke-packaged items cannot be returned unless they arrive faulty or damaged.</p><p><strong>How to start a return:</strong> Send your order number, photos, and issue summary by email or WhatsApp. Please do not ship any parcel back until our team confirms the return details in writing.</p>',

        'terms_seo_title' => 'Terms of Use | Resources Enterprises',
        'terms_seo_desc' => 'Terms of use for ordering and browsing Resources Enterprises.',
        'terms_published' => '1',
        'terms_updated_date' => date('F j, Y'),
        'terms_content' => '<p><strong>Orders &amp; Availability:</strong> All orders placed through Resources Enterprises are subject to product availability and order confirmation. For bank transfer payments, processing begins once payment receipt is verified.</p><p><strong>Product Specifications:</strong> We aim to present accurate measurements, weights, materials, and box contents for every item. Minor finish variations may occur on handcrafted cutlery.</p><p><strong>Pricing &amp; Trade Quotes:</strong> Retail prices are listed in the active store currency. Bulk, wholesale, and international export quotes are issued in writing with validity dates, lead times, and agreed shipping terms.</p><p><strong>Shipping &amp; Returns:</strong> Delivery, customs responsibilities, and return eligibility are governed by our Shipping Information and Returns Policy pages.</p><p><strong>Custom &amp; Engraved Orders:</strong> Custom branding, engraving layouts, and packaging proofs must be approved in writing prior to production.</p><p><strong>Contact:</strong> Questions about these terms can be directed to our operations team via email or WhatsApp.</p>',

        'privacy_seo_title' => 'Privacy Policy | Resources Enterprises',
        'privacy_seo_desc' => 'How Resources Enterprises collects, uses and protects personal information.',
        'privacy_updated_date' => date('F j, Y'),
        'privacy_content' => '<p>Resources Enterprises collects only the information needed to process orders and enquiries: your name, email address, phone/WhatsApp number, shipping address, and order details.</p><p>We use essential session cookies for cart and login functionality and never sell your personal data to third parties. For privacy questions or data deletion requests, contact us using our listed email or WhatsApp.</p>',

        // SEO, OG, Analytics, SMTP
        'og_default_image' => 'logo/logo.png',
        'ga4_measurement_id' => '',
        'gsc_verification_meta' => '',
        'notification_email' => 'resourceent.operations@gmail.com',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_encryption' => 'tls',
        'smtp_from_name' => 'Resources Enterprises',
    ];
}

/**
 * Load all site settings (cached statically during request; call with $refresh = true after update).
 */
function get_all_settings(PDO $pdo, bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = default_site_settings();
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        $cache = array_merge($defaults, is_array($rows) ? $rows : []);
    } catch (Throwable) {
        $cache = $defaults;
    }

    return $cache;
}

/**
 * Get a single site setting.
 */
function site_setting(string $key, string $default = ''): string
{
    global $pdo;
    if (!($pdo instanceof PDO)) {
        $defs = default_site_settings();
        return $defs[$key] ?? $default;
    }
    $all = get_all_settings($pdo);
    return array_key_exists($key, $all) ? (string) $all[$key] : $default;
}

/**
 * Get a boolean site setting ('1' / 'true' / 'yes' => true).
 */
function site_setting_bool(string $key, bool $default = false): bool
{
    $val = strtolower(trim(site_setting($key, $default ? '1' : '0')));
    return in_array($val, ['1', 'true', 'yes', 'on'], true);
}

/**
 * Insert or update a site setting and refresh cache.
 */
function update_site_setting(PDO $pdo, string $key, string $value, string $group = 'general'): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, setting_group, updated_at)
         VALUES (:k, :v, :g, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_at = NOW()'
    );
    $stmt->execute([':k' => $key, ':v' => $value, ':g' => $group]);
    get_all_settings($pdo, true);
}

/**
 * Check if a string contains an unconfirmed [CONFIRM...] placeholder.
 * Public pages hide blocks/sentences containing unconfirmed placeholders (DEV-W1 & Go-Live Checklist).
 */
function is_placeholder_confirm(?string $text): bool
{
    if ($text === null || trim($text) === '') {
        return true;
    }
    return stripos($text, '[CONFIRM') !== false;
}

/**
 * Return text only if it is confirmed (contains no [CONFIRM...] placeholder), otherwise empty string.
 * Strips partial "[CONFIRM...]" inline hints if mixed with confirmed sentences.
 */
function confirmed_text_or_empty(?string $text): string
{
    if ($text === null) {
        return '';
    }
    $clean = preg_replace('/\[CONFIRM[^\]]*\]/i', '', $text);
    $clean = trim((string) preg_replace('/\s{2,}/', ' ', (string) $clean));
    if ($clean === '' || $clean === '<p></p>') {
        return '';
    }
    return $clean;
}

/**
 * Resolve product image safely for public display:
 * Blocks stock image library URLs (images.unsplash.com) per DEV-I1 and returns null when missing so DEV-I2 placeholder shows.
 */
function public_product_image(?string $imageUrl): ?string
{
    $imageUrl = trim((string) $imageUrl);
    if ($imageUrl === '') {
        return null;
    }
    if (stripos($imageUrl, 'images.unsplash.com') !== false) {
        return null;
    }
    return $imageUrl;
}

/**
 * Fetch active (or all) categories formatted as a 2-level tree with product counts.
 */
function get_category_tree(PDO $pdo, bool $activeOnly = true): array
{
    try {
        $where = $activeOnly ? "WHERE c.status = 'active' AND c.is_draft = 0" : '';
        $sql = "SELECT c.*,
                (
                    SELECT COUNT(DISTINCT p.id)
                    FROM products p
                    LEFT JOIN product_categories pc ON pc.product_id = p.id
                    WHERE p.active = 1 AND p.is_draft = 0
                      AND (
                          pc.category_id = c.id
                          OR p.category = c.name
                          OR p.subcategory = c.name
                          OR (c.slug = 'kitchen-knives' AND p.category = 'Cutlery')
                      )
                ) AS product_count
                FROM categories c
                {$where}
                ORDER BY c.sort_order ASC, c.name ASC";

        $rows = $pdo->query($sql)->fetchAll();
        $parents = [];
        $childrenByParent = [];

        foreach ($rows as $row) {
            if (empty($row['parent_id'])) {
                $row['children'] = [];
                $parents[(int) $row['id']] = $row;
            } else {
                $childrenByParent[(int) $row['parent_id']][] = $row;
            }
        }

        foreach ($childrenByParent as $pid => $kids) {
            if (isset($parents[$pid])) {
                $parents[$pid]['children'] = $kids;
            } elseif (!$activeOnly) {
                // Orphaned child fallback in admin view
                foreach ($kids as $k) {
                    $k['children'] = [];
                    $parents[(int) $k['id']] = $k;
                }
            }
        }

        return array_values($parents);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Fetch a category row by slug or name.
 */
function find_category(PDO $pdo, string $slugOrName): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = :s OR LOWER(name) = LOWER(:n) LIMIT 1');
        $stmt->execute([':s' => $slugOrName, ':n' => $slugOrName]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable) {
        return null;
    }
}

/**
 * Build breadcrumb items for category/subcategory/product pages.
 */
function build_breadcrumbs(PDO $pdo, ?array $category = null, ?array $product = null): array
{
    $crumbs = [
        ['label' => 'Home', 'url' => url('index.php')],
    ];

    if ($category) {
        if (!empty($category['parent_id'])) {
            $pStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $pStmt->execute([(int) $category['parent_id']]);
            $parent = $pStmt->fetch();
            if ($parent) {
                $crumbs[] = [
                    'label' => $parent['name'],
                    'url' => url($parent['slug']),
                ];
            }
        }
        $crumbs[] = [
            'label' => $category['name'],
            'url' => url($category['slug']),
        ];
    }

    if ($product) {
        $crumbs[] = [
            'label' => $product['name'],
            'url' => '',
        ];
    }

    return $crumbs;
}

/**
 * Check url_redirects table and issue 301 redirect if matching old URL/path is found.
 */
function handle_url_redirects(PDO $pdo): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    try {
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $parsedPath = trim((string) parse_url($rawUri, PHP_URL_PATH), '/');
        $queryString = (string) parse_url($rawUri, PHP_URL_QUERY);

        // Normalize subfolder prefix if running under /enterprise
        $scriptDir = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && str_starts_with($parsedPath, $scriptDir)) {
            $parsedPath = trim(substr($parsedPath, strlen($scriptDir)), '/');
        }

        $candidates = [];
        if ($queryString !== '') {
            $candidates[] = $parsedPath . '?' . $queryString;
            $candidates[] = $parsedPath . '?' . urldecode($queryString);
        }
        if ($parsedPath !== '') {
            $candidates[] = $parsedPath;
            $candidates[] = '/' . $parsedPath;
        }

        // Handle legacy ?category=Cutlery explicitly too
        if ($parsedPath === 'products.php' && isset($_GET['category'])) {
            $catParam = strtolower(trim((string) $_GET['category']));
            if ($catParam === 'cutlery') {
                header('Location: ' . url('kitchen-knives'), true, 301);
                exit;
            }
        }

        if ($candidates === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmt = $pdo->prepare("SELECT new_path, status_code FROM url_redirects WHERE old_path IN ($placeholders) LIMIT 1");
        $stmt->execute($candidates);
        $redir = $stmt->fetch();

        if ($redir && !empty($redir['new_path'])) {
            $target = str_contains($redir['new_path'], '://') ? $redir['new_path'] : url(ltrim($redir['new_path'], '/'));
            header('Location: ' . $target, true, (int) ($redir['status_code'] ?: 301));
            exit;
        }
    } catch (Throwable) {
        // Skip silently if redirects table missing
    }
}
