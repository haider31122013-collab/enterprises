<?php
declare(strict_types=1);

/**
 * Render a product card consistently across Homepage, Category, Products, and Related sections.
 * Enforces DEV-I1 (blocks Unsplash), DEV-I2 ("Photo coming soon"), DEV-I3 (WebP/lazy), DEV-T4 ("Add to cart").
 */
function render_product_card(array $p, bool $lazy = true): void
{
    $imgPath = public_product_image($p['thumbnail_url'] ?: ($p['image_url'] ?? ''));
    $altText = !empty($p['image_alt']) ? (string) $p['image_alt'] : (string) $p['name'];
    $prodUrl = url('product.php?slug=' . urlencode((string) $p['slug']));
    $cartBtnLabel = site_setting('cart_button_label', 'Add to cart');
    $isInquiry = !empty($p['inquiry_only']);
    $showQuoteNote = site_setting_bool('show_quote_currency_note', true);
    ?>
    <article class="product-card fade">
      <figure>
        <a href="<?= h($prodUrl) ?>" style="display:block;width:100%;height:100%;">
          <?php if ($imgPath): ?>
            <?= render_responsive_image($imgPath, $altText, $lazy) ?>
          <?php else: ?>
            <div class="photo-coming-soon" style="width:100%;height:100%;min-height:240px;background:#e5e7eb;color:#4b5563;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.9rem;text-align:center;padding:20px;">
              Photo coming soon
            </div>
          <?php endif; ?>
        </a>
        <div class="icons-overlay">
          <a href="<?= h($prodUrl) ?>" class="icon-action view-icon" title="View product">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </a>
          <?php if (site_setting_bool('show_customer_accounts', true)): ?>
            <button class="icon-action heart-icon" data-id="<?= h((string) $p['id']) ?>" title="Add to favorites">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l8.78-8.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
              </svg>
            </button>
          <?php endif; ?>
        </div>
      </figure>

      <div class="product-card-content">
        <p class="product-category"><?= h($p['category']) ?></p>
        <h3><a href="<?= h($prodUrl) ?>"><?= h($p['name']) ?></a></h3>
        <?php if (!empty($p['blade_length'])): ?>
          <p style="font-size:0.82rem;color:var(--muted);margin-bottom:6px;">Blade: <?= h($p['blade_length']) ?></p>
        <?php endif; ?>
        <?php if (!empty($p['short_description']) || !empty($p['description'])): ?>
          <p class="helper-text" style="font-size:0.86rem;line-height:1.5;margin-bottom:12px;">
            <?= h(mb_strimwidth((string) ($p['short_description'] ?: $p['description']), 0, 110, '...')) ?>
          </p>
        <?php endif; ?>
        <p class="price"><?= h(money((float) $p['price'])) ?></p>
        <?php if ($showQuoteNote): ?>
          <p style="font-size:0.75rem;color:var(--muted);margin-top:3px;"><?= h(site_setting('quote_currency_note_text', 'For USD or GBP pricing and shipping, request a quote.')) ?></p>
        <?php endif; ?>
      </div>

      <?php if ($isInquiry): ?>
        <div class="bucket-form">
          <a href="<?= h(url('corporate-orders.php?product=' . urlencode((string) $p['name']))) ?>" class="product-bucket" style="display:flex;align-items:center;justify-content:center;text-decoration:none;min-height:44px;">
            Request a quote
          </a>
        </div>
      <?php else: ?>
        <form method="post" action="<?= h(url('cart.php')) ?>" class="bucket-form" onsubmit="trackSiteEvent('add_to_cart', {item_name: <?= json_encode((string) $p['name']) ?>})">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= h((string) $p['id']) ?>">
          <input type="hidden" name="quantity" value="1">
          <button type="submit" class="product-bucket" style="min-height:44px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <?= h($cartBtnLabel) ?>
          </button>
        </form>
      <?php endif; ?>
    </article>
    <?php
}
