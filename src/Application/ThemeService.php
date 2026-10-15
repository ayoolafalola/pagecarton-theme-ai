<?php
declare(strict_types=1);
namespace PageCarton\Application;
use PageCarton\AI\ThemeEditor;
use PageCarton\Operations\OperationApplier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\{ThemeRepositoryInterface,VersionStore};
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;

final class ThemeService
{
 public function __construct(private readonly ThemeRepositoryInterface $themes,private readonly VersionStore $versions,private readonly OperationApplier $operations=new OperationApplier(),private readonly ThemeValidator $validator=new ThemeValidator(),private readonly PageCartonCompiler $compiler=new PageCartonCompiler()){}
 public function create(string $id,ThemeState $theme):ThemeState{$this->validator->validate($theme)->throwIfInvalid();if($this->themes->exists($id))throw new \RuntimeException("Theme already exists: {$id}");$version=$this->versions->commit($id,$theme);$theme->theme['version']=$version;$this->themes->save($id,$theme);return $theme;}
 public function load(string $id):ThemeState{return $this->themes->load($id);}
 public function list():array{return $this->themes->list();}
 public function history(string $id):array{return $this->versions->history($id);}
 public function apply(string $id,array $operations):ThemeState{$current=$this->themes->load($id);$updated=$this->operations->applyMany($current,$operations);$this->validator->validate($updated)->throwIfInvalid();$version=$this->versions->commit($id,$updated,$operations);$updated->theme['version']=$version;$this->themes->save($id,$updated);return $updated;}
 public function applyAI(string $id,ThemeEditor $editor,string $instruction,?string $pageId=null,?string $componentId=null):array{if(trim($instruction)==='')throw new \InvalidArgumentException('AI instruction cannot be empty.');$current=$this->themes->load($id);$operations=$editor->operations($current,$instruction,$pageId,$componentId);if($operations===[])throw new \RuntimeException('AI returned no operations.');$updated=$this->apply($id,$operations);return ['theme'=>$updated,'operations'=>$operations];}
 public function undo(string $id):ThemeState{$state=$this->versions->undo($id);$this->themes->save($id,$state);return $state;}
 public function redo(string $id):ThemeState{$state=$this->versions->redo($id);$this->themes->save($id,$state);return $state;}
 public function exportZip(string $id,string $filename):void{$this->compiler->writeZip($this->themes->load($id),$filename);}
}
