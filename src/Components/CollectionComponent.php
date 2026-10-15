<?php
declare(strict_types=1);
namespace PageCarton\Components;
use PageCarton\Theme\{ThemeComponent, ThemeState};
final class CollectionComponent extends AbstractComponent
{
    public function getType():string{return 'collection';}
    public function schema():array{return ['required'=>['post_type'],'properties'=>['heading'=>'string','post_type'=>'string','display'=>'string','show_image'=>'boolean','columns'=>'integer','pagination'=>'boolean','page_size'=>'integer','category'=>'array']];}
    public function renderEditor(ThemeComponent $c,ThemeState $t):string{$p=$this->props($c,$t);$type=str_replace(['-','_'],' ',(string)($p['post_type']??'content'));$columns=max(1,min(4,(int)($p['columns']??3)));$display=in_array($p['display']??'',['grid','cards','list','carousel','slideshow','featured'],true)?$p['display']:'cards';$items='';for($i=1;$i<=$columns;$i++){$image=!empty($p['show_image'])?'<div class="pc-card-image">Image '.$i.'</div>':'';$items.='<article class="pc-card">'.$image.'<span class="pc-card-label">'.$this->e(ucwords($type)).'</span><h3>Sample '.$this->e(ucwords($type)).' '.$i.'</h3><p>Dynamic content will appear here when installed in PageCarton.</p></article>';}return $this->section($c,'<div class="pc-collection-heading"><div><span class="pc-eyebrow">'.ucwords($this->e($display)).' collection</span><h2>'.$this->e($p['heading']??'Collection').'</h2></div><span class="pc-dynamic-badge">'.$this->e($p['post_type']??'content').'</span></div><div class="pc-grid pc-collection-'.$display.' pc-columns-'.$columns.'">'.$items.'</div>',true);}
    public function renderExport(ThemeComponent $c,ThemeState $t):string{$p=$this->props($c,$t);$columns=max(1,(int)($p['columns']??3));$items='';for($i=0;$i<$columns;$i++)$items.='<article class="pc-card"><h3>Collection item</h3></article>';return $this->section($c,'<h2>'.$this->e($p['heading']??'').'</h2><div class="pc-grid pc-columns-'.$columns.'">'.$items.'</div>',false);}
}
