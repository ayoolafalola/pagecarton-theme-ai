<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class WidgetRegistry
{
    private const DEFINITIONS = [
        'Application_Article_ShowAll' => ['required' => ['class','article_types','add_a_new_post'],'parameters' => ['class','add_a_new_post','allow_dynamic_category_selection','article_types','true_post_type','cache_post_list','cache_timeout','category_name','category','cover_photo_height','cover_photo_width','default_cover_photo','inverse_order','length_of_description','length_of_title','list_page_number_offset','no_of_post_to_show','order_by','post_type_custom_fields','show_post_without_this_key','skip_articles_without_this_key','trending','pc_module_url_values_category_offset','pc_module_url_values_request_fallback'],'variables' => ['article_title','article_description','article_content','post_link','document_url_uri','item_price_with_currency','item_old_price','price_percentage_savings','button_add_to_cart','full_name','position','number','feature_1','feature_2','feature_3','feature_4','feature_5','pagination_url','pagination_number','paginator_current_page_number'],'multidimensional' => true],
        'Application_Article_View' => ['required' => ['class'],'parameters' => ['class','article_url'],'variables' => ['article_title','document_url_uri','article_description','article_content']],
        'Application_SiteInfo' => ['required' => ['class'],'parameters' => ['class'],'variables' => ['site_headline','site_description','cover_photo']],
        'Ayoola_Page_Info' => ['required' => ['class'],'parameters' => ['class'],'variables' => ['title','description','cover_photo']],
        'Ayoola_Menu' => ['required' => ['class'],'parameters' => ['class','menu_name'],'variables' => ['url','option_name'],'multidimensional' => true],
        'Application_Category_ShowAll' => ['required' => ['class','add_a_new_post'],'parameters' => ['class','add_a_new_post','no_of_post_to_show'],'variables' => ['category_name','category_label','category_description','post_link','document_url_uri','article_title','article_description'],'multidimensional' => true],
        'Application_Subscription_Cart' => ['required' => ['class'],'parameters' => ['class'],'variables' => ['no_of_distinct_items','no_of_items','total_price','grand_total_price','currency','empty_cart_url','total_surcharge','subscription_label','item_link','delete_url','multiple','price','total','document_url_uri'],'multidimensional' => true],
        'Application_Subscription_Checkout' => ['required' => ['class'],'parameters' => ['class'],'variables' => []],
        'Application_ContactUs_Creator' => ['required' => ['class'],'parameters' => ['class'],'variables' => []],
        'Application_Global' => ['required' => ['class'],'parameters' => ['class','url_whitelist','url_blacklist'],'variables' => []],
    ];

    public function has(string $name): bool
    {
        return isset(self::DEFINITIONS[$name]);
    }

    public function get(string $name): array
    {
        if (!$this->has($name)) {
            throw new \InvalidArgumentException("Unknown widget: {$name}");
        }
        return self::DEFINITIONS[$name];
    }

    public function all(): array
    {
        return self::DEFINITIONS;
    }

    public function parameterAllowed(string $widget, string $parameter): bool
    {
        return $this->has($widget) && in_array($parameter, $this->get($widget)['parameters'], true);
    }

    public function variableAllowed(string $widget, string $variable): bool
    {
        return $this->has($widget) && in_array($variable, $this->get($widget)['variables'], true);
    }
}
