<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

use PageCarton\Theme\ThemeState;

final class DesignCssRenderer
{
    public function render(ThemeState $theme): string
    {
        $c = $theme->design['colors'] ?? [];
        $t = $theme->design['typography'] ?? [];
        $layout = $theme->design['layout'] ?? [];
        $buttons = $theme->design['buttons'] ?? [];
        $primary = $this->color($c['primary'] ?? '#2563eb');
        $secondary = $this->color($c['secondary'] ?? '#0f172a');
        $background = $this->color($c['background'] ?? '#ffffff');
        $surface = $this->color($c['surface'] ?? '#f1f5f9');
        $text = $this->color($c['text'] ?? '#172033');
        $muted = $this->color($c['muted'] ?? '#64748b');
        $heading = $this->font($t['heading'] ?? 'Inter');
        $body = $this->font($t['body'] ?? 'Inter');
        $width = $this->number($layout['max_width'] ?? 1160, 720, 1600) . 'px';
        $section = $this->number($layout['section_spacing'] ?? 96, 32, 180) . 'px';
        $radius = $this->number($buttons['radius'] ?? 10, 0, 40) . 'px';
        $buttonY = $this->number($buttons['padding_y'] ?? 14, 6, 28) . 'px';
        $buttonX = $this->number($buttons['padding_x'] ?? 22, 10, 48) . 'px';
        $css = $this->collectionStyles() . $this->slideshowStyles() . ":root{--pc-primary:{$primary};--pc-secondary:{$secondary};--pc-bg:{$background};--pc-surface:{$surface};--pc-text:{$text};--pc-muted:{$muted};--pc-heading:{$heading};--pc-body:{$body};--pc-width:{$width};--pc-section-space:{$section};--pc-radius:{$radius};--pc-button-y:{$buttonY};--pc-button-x:{$buttonX}}";
        $css .= '*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--pc-bg);color:var(--pc-text);font-family:var(--pc-body),system-ui,sans-serif;line-height:1.65}h1,h2,h3{font-family:var(--pc-heading),system-ui,sans-serif;line-height:1.12;letter-spacing:-.025em;margin:0 0 1rem}h1{font-size:clamp(2.6rem,6vw,5.5rem)}h2{font-size:clamp(2rem,4vw,3.4rem)}p{margin:0 0 1.4rem;color:var(--pc-muted);font-size:1.06rem}.container{width:min(var(--pc-width),calc(100% - 40px));margin:auto}.pc-header{position:sticky;top:0;z-index:10;background:color-mix(in srgb,var(--pc-bg) 90%,transparent);backdrop-filter:blur(12px);border-bottom:1px solid color-mix(in srgb,var(--pc-text) 10%,transparent)}.pc-header .container{min-height:74px;display:flex;align-items:center;justify-content:space-between;gap:24px}.site-logo{font-weight:800;font-size:1.2rem;color:var(--pc-secondary);text-decoration:none}.pc-header nav ul{display:flex;align-items:center;gap:24px;margin:0;padding:0;list-style:none}.pc-header nav a{color:var(--pc-text);text-decoration:none;font-weight:600}.pc-header nav li.active>a{color:var(--pc-primary)}.pc-section{padding:var(--pc-section-space) 0;background:var(--pc-section-bg,transparent);text-align:var(--pc-align,left)}.pc-section:nth-child(even){background:var(--pc-section-bg,var(--pc-surface))}.pc-section[data-spacing="compact"]{padding:calc(var(--pc-section-space)*.55) 0}.pc-section[data-spacing="spacious"]{padding:calc(var(--pc-section-space)*1.35) 0}.pc-hero{min-height:72vh;display:grid;align-items:center;background:var(--pc-section-bg,linear-gradient(135deg,color-mix(in srgb,var(--pc-primary) 12%,var(--pc-bg)),var(--pc-bg)))}.pc-hero-content{max-width:850px}.pc-centered .pc-hero-content{text-align:center;margin:auto}.pc-button{display:inline-flex;padding:var(--pc-button-y) var(--pc-button-x);border-radius:var(--pc-radius);background:var(--pc-primary);color:#fff;text-decoration:none;font-weight:700}.pc-text .container{max-width:850px}.pc-cta{text-align:center;background:var(--pc-section-bg,var(--pc-secondary))!important;color:#fff}.pc-cta p{color:#cbd5e1}.pc-grid{display:grid;gap:24px}.pc-columns-2{grid-template-columns:repeat(2,minmax(0,1fr))}.pc-columns-3{grid-template-columns:repeat(3,minmax(0,1fr))}.pc-columns-4{grid-template-columns:repeat(4,minmax(0,1fr))}.pc-card{padding:28px;background:var(--pc-bg);border:1px solid color-mix(in srgb,var(--pc-text) 10%,transparent);border-radius:1rem;box-shadow:0 14px 40px #0f172a0d}.pc-collection-heading{display:flex;align-items:end;justify-content:space-between;gap:20px;margin-bottom:28px}.pc-eyebrow,.pc-card-label{display:block;color:var(--pc-primary);font-weight:800;font-size:.75rem;text-transform:uppercase;margin-bottom:8px}.pc-dynamic-badge{padding:7px 11px;border-radius:99px;background:var(--pc-surface);color:var(--pc-primary);font-weight:700}.pc-footer{padding:40px 0;background:var(--pc-secondary);color:#fff}@media(max-width:760px){.pc-header .container{padding:16px 0;flex-direction:column}.pc-header nav ul{flex-wrap:wrap;justify-content:center}.pc-grid,.pc-columns-2,.pc-columns-3,.pc-columns-4{grid-template-columns:1fr}.pc-hero{min-height:62vh}}';
        $css .= 'main{display:grid;grid-template-columns:repeat(12,minmax(0,1fr))}.pc-section{grid-column:span 12}.pc-col-6{grid-column:span 6}.pc-col-4{grid-column:span 4}.pc-col-8{grid-column:span 8}.site-logo img{display:block;max-width:190px;max-height:58px}.pc-footer-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:28px;margin-bottom:24px}.pc-section-image{display:block;width:100%;max-height:560px;object-fit:cover;border-radius:1rem;margin-top:28px}.pc-card-image,.pc-card-cover{display:block;width:100%;height:180px;object-fit:cover;background:linear-gradient(135deg,var(--pc-primary),var(--pc-secondary));color:#fff;margin-bottom:20px;border-radius:.7rem}.pc-collection-list{grid-template-columns:1fr!important}.pc-collection-list .pc-card{display:grid;grid-template-columns:minmax(160px,30%) 1fr;gap:16px}.pc-interactive{position:relative}.pc-collection-carousel{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;padding-bottom:14px;scrollbar-width:none}.pc-collection-carousel::-webkit-scrollbar{display:none}.pc-collection-carousel .pc-card{flex:0 0 min(360px,82vw);scroll-snap-align:start}.pc-collection-slideshow{display:block;min-height:280px}.pc-collection-slideshow .pc-card{display:none}.pc-collection-slideshow .pc-card.is-active{display:block;animation:pc-slide-in .35s ease}.pc-slider-controls{display:flex;justify-content:flex-end;gap:8px;margin-bottom:14px}.pc-slider-controls button{display:grid;place-items:center;width:42px;height:42px;border:1px solid color-mix(in srgb,var(--pc-text) 18%,transparent);border-radius:50%;background:var(--pc-bg);color:var(--pc-text);font:inherit;font-size:1.2rem;cursor:pointer}.pc-slider-controls button:hover,.pc-slider-controls button:focus-visible{background:var(--pc-primary);color:#fff}.pc-slider-dots{display:flex;justify-content:center;gap:8px;margin-top:16px}.pc-slider-dot{width:10px;height:10px;padding:0;border:0;border-radius:50%;background:color-mix(in srgb,var(--pc-text) 25%,transparent);cursor:pointer}.pc-slider-dot.is-active{background:var(--pc-primary);transform:scale(1.2)}@keyframes pc-slide-in{from{opacity:0;transform:translateX(12px)}to{opacity:1;transform:none}}.pc-collection-featured .pc-card:first-child{grid-column:1/-1;padding:42px}.pc-section-icon{display:inline-grid;place-items:center;width:44px;height:44px;margin-bottom:16px;border-radius:12px;background:var(--pc-primary);color:#fff;font-size:22px}@media(prefers-reduced-motion:reduce){.pc-collection-carousel{scroll-behavior:auto}.pc-collection-slideshow .pc-card.is-active{animation:none}}@media(max-width:760px){.pc-col-4,.pc-col-6,.pc-col-8{grid-column:span 12}}';
        $css .= $this->variantStyles() . NavigationStyle::css();
        $custom = (string) ($theme->design['custom_css'] ?? '');
        if ($custom !== '') {
            $css .= "\n/* Custom theme CSS */\n" . $this->customCss($custom);
        }
        return $css . "\n";
    }

    private function color(string $value): string
    {
        return preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $value) ? $value : '#2563eb';
    }

    private function font(string $value): string
    {
        return preg_match('/^[A-Za-z0-9 _-]{1,60}$/', $value) ? "'{$value}'" : "'Inter'";
    }

    private function number(mixed $value, int $min, int $max): int
    {
        return max($min, min($max, (int) $value));
    }

    private function customCss(string $css): string
    {
        if (strlen($css) > 20000 || preg_match('/<|@import|expression\s*\(|javascript\s*:/i', $css)) {
            throw new \InvalidArgumentException('Custom CSS contains unsupported or unsafe content.');
        }
        return $css;
    }

    private function collectionStyles(): string
    {
        return '.pc-style-cards-clean .pc-card{box-shadow:none;border-top:3px solid var(--pc-primary)}.pc-style-cards-image .pc-card,.pc-style-product-shop .pc-card,.pc-style-product-minimal .pc-card{padding:18px}.pc-style-cards-image .pc-card-cover{height:220px}.pc-style-cards-overlay .pc-card{position:relative;min-height:360px;overflow:hidden;color:#fff;background:#111827}.pc-style-cards-overlay .pc-card-cover{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:.55}.pc-style-cards-overlay .pc-card>*:not(.pc-card-cover){position:relative;z-index:1}.pc-style-cards-overlay .pc-card p{color:#e2e8f0}.pc-style-list-editorial .pc-card{display:grid;grid-template-columns:minmax(180px,32%) 1fr;align-items:center}.pc-style-featured-split .pc-card:first-child{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr;gap:30px;padding:42px}.pc-style-carousel-peek .pc-card{flex-basis:min(430px,86vw)}.pc-style-carousel-centered{padding-inline:12vw}.pc-style-carousel-centered .pc-card{text-align:center;transform:scale(.94)}.pc-style-carousel-coverflow .pc-card{flex-basis:min(460px,85vw);transform:perspective(900px) rotateY(-5deg);box-shadow:0 28px 70px #0f172a30}.pc-style-carousel-minimal .pc-card{box-shadow:none;border:0;border-left:4px solid var(--pc-primary);background:transparent}.pc-style-slideshow-hero .pc-card,.pc-style-slideshow-cinematic .pc-card{position:relative;min-height:560px;padding:clamp(32px,7vw,90px);overflow:hidden;color:#fff;background:#0f172a}.pc-style-slideshow-hero .pc-card-cover,.pc-style-slideshow-cinematic .pc-card-cover{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:.45}.pc-style-slideshow-hero .pc-card>*:not(.pc-card-cover),.pc-style-slideshow-cinematic .pc-card>*:not(.pc-card-cover){position:relative;z-index:1;max-width:720px}.pc-style-slideshow-hero p,.pc-style-slideshow-cinematic p{color:#e2e8f0}.pc-style-slideshow-split .pc-card.is-active{display:grid;grid-template-columns:1fr 1fr;align-items:center;gap:36px}.pc-style-slideshow-split .pc-card-cover{height:420px}.pc-style-slideshow-fade .pc-card.is-active{animation:pc-fade-in .6s ease}.pc-style-slideshow-cinematic .pc-card{min-height:70vh}.pc-style-slideshow-quote .pc-card{text-align:center;padding:60px clamp(24px,8vw,100px);font-size:1.2rem}.pc-style-testimonial-quotes .pc-card:before{content:"“";display:block;color:var(--pc-primary);font:700 4rem Georgia;line-height:.7}.pc-style-testimonial-portraits .pc-card{text-align:center}.pc-style-testimonial-portraits .pc-card-cover{width:96px;height:96px;border-radius:50%;margin-inline:auto}.pc-style-product-shop .pc-card-cover,.pc-style-product-minimal .pc-card-cover{height:280px}.pc-style-product-minimal .pc-card{border:0;box-shadow:none}.pc-style-product-editorial .pc-card:first-child{background:var(--pc-secondary);color:#fff}.pc-style-metrics-band .pc-card{text-align:center;border:0;box-shadow:none;background:transparent}.pc-style-metrics-band .pc-metric{display:block;color:var(--pc-primary);font-size:clamp(2.5rem,6vw,5rem)}.pc-style-pricing-plans .pc-card{border-top:5px solid var(--pc-primary);text-align:center}.pc-style-gallery-mosaic .pc-card:nth-child(3n+1){grid-row:span 2}.pc-style-gallery-mosaic .pc-card-cover{height:100%;min-height:260px}.pc-style-cta-banner .pc-card{display:flex;align-items:center;justify-content:space-between;gap:24px;background:var(--pc-secondary);color:#fff}.pc-style-cta-visual .pc-card{border-radius:0}.pc-byline{display:block;color:var(--pc-muted);margin:-6px 0 14px}@keyframes pc-fade-in{from{opacity:0}to{opacity:1}}@media(max-width:760px){.pc-style-list-editorial .pc-card,.pc-style-featured-split .pc-card:first-child,.pc-style-slideshow-split .pc-card.is-active{grid-template-columns:1fr}.pc-style-slideshow-hero .pc-card,.pc-style-slideshow-cinematic .pc-card{min-height:440px}}';
    }

    /** Section layouts chosen in the editor's Layout field. */
    private function variantStyles(): string
    {
        return '.pc-hero.pc-split .pc-hero-content{max-width:none;display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);column-gap:56px;align-items:center}.pc-hero.pc-split .pc-hero-content>*{grid-column:1}.pc-hero.pc-split .pc-hero-content>.pc-button{justify-self:start}.pc-hero.pc-split .pc-hero-content>.pc-section-image{grid-column:2;grid-row:1/span 5;margin:0;height:100%;min-height:380px;max-height:620px;box-shadow:0 30px 80px #0f172a2e}'
            . '.pc-hero.pc-image-background{min-height:80vh;color:#fff;background-size:cover;background-position:center}.pc-hero.pc-image-background h1{color:#fff}.pc-hero.pc-image-background p{color:#ffffffd9}'
            . '.pc-text.pc-narrow .container{max-width:680px}.pc-text.pc-narrow p{font-size:1.15rem;line-height:1.8}'
            . '.pc-text.pc-two-column .container{max-width:var(--pc-width);display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);column-gap:64px;align-items:start}.pc-text.pc-two-column .container>*{grid-column:2}.pc-text.pc-two-column .container>h2{grid-column:1;grid-row:1/span 3}'
            . '.pc-text.pc-feature .container{max-width:var(--pc-width);display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);column-gap:64px;align-items:center}.pc-text.pc-feature .container>*{grid-column:1}.pc-text.pc-feature .container>.pc-section-image{grid-column:2;grid-row:1/span 4;margin:0;height:100%;min-height:340px}'
            . '.pc-cta.pc-banner{background:var(--pc-section-bg,var(--pc-primary))!important}.pc-cta.pc-banner p{color:#ffffffd9}.pc-cta.pc-banner .pc-button{background:#fff;color:var(--pc-primary)}'
            . '.pc-section.pc-cta.pc-card{padding:var(--pc-section-space) 0;border:0;border-radius:0;box-shadow:none;background:var(--pc-bg)!important;color:var(--pc-text)}.pc-cta.pc-card .container{padding:64px 40px;border-radius:1.5rem;background:var(--pc-section-bg,var(--pc-secondary));color:#fff}.pc-cta.pc-card p{color:#ffffffcc}'
            . '.pc-cta.pc-split .container{display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:40px;align-items:center;text-align:left}.pc-cta.pc-split .container>*{grid-column:1}.pc-cta.pc-split .container>.pc-button{grid-column:2;grid-row:1/span 3}'
            . '@media(max-width:760px){.pc-hero.pc-split .pc-hero-content,.pc-text.pc-two-column .container,.pc-text.pc-feature .container,.pc-cta.pc-split .container{display:block}.pc-hero.pc-split .pc-section-image,.pc-text.pc-feature .pc-section-image{margin-top:28px;min-height:0}}';
    }

    private function slideshowStyles(): string
    {
        return '.pc-style-slideshow-hero .pc-card{flex-direction:column;justify-content:flex-end;min-height:620px}.pc-style-slideshow-hero .pc-card.is-active,.pc-style-slideshow-cinematic .pc-card.is-active{display:flex!important}.pc-style-slideshow-hero .pc-card-cover{filter:saturate(1.15);opacity:.55}.pc-style-slideshow-split .pc-card{padding:0;overflow:hidden}.pc-style-slideshow-split .pc-card-cover{height:100%;min-height:460px;margin:0;grid-row:1/5}.pc-style-slideshow-split .pc-card h3,.pc-style-slideshow-split .pc-card p,.pc-style-slideshow-split .pc-card .pc-byline{margin-inline:36px}.pc-style-slideshow-fade .pc-card{position:relative;min-height:540px;padding:clamp(40px,8vw,100px);text-align:center;overflow:hidden;background:#fff}.pc-style-slideshow-fade .pc-card-cover{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:.18;filter:blur(1px)}.pc-style-slideshow-fade .pc-card>*:not(.pc-card-cover){position:relative;z-index:1;max-width:700px;margin-inline:auto}.pc-style-slideshow-cinematic{background:#080b12;padding:18px}.pc-style-slideshow-cinematic .pc-card{min-height:68vh;border-radius:0;flex-direction:column;justify-content:flex-end;border-block:12px solid #080b12}.pc-style-slideshow-cinematic .pc-card-cover{opacity:.62;filter:contrast(1.08)}.pc-style-slideshow-quote .pc-card{text-align:center;min-height:430px;background:linear-gradient(135deg,var(--pc-surface),var(--pc-bg))}.pc-style-slideshow-quote .pc-card:before{content:"“";display:block;color:var(--pc-primary);font:700 5rem Georgia;line-height:.6}.pc-style-slideshow-quote .pc-card-cover{width:110px;height:110px;border-radius:50%;margin:0 auto 24px;box-shadow:0 0 0 8px color-mix(in srgb,var(--pc-primary) 12%,transparent)}@media(max-width:760px){.pc-style-slideshow-split .pc-card-cover{min-height:280px}.pc-style-slideshow-hero .pc-card{min-height:500px}}';
    }
}
