<?php
declare(strict_types=1);
namespace PageCarton\Assets;

final class AssetManager
{
 private const MIME_EXTENSIONS=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','image/svg+xml'=>'svg','image/vnd.microsoft.icon'=>'ico','image/x-icon'=>'ico','application/ico'=>'ico','application/x-ico'=>'ico','font/woff2'=>'woff2'];
 public function __construct(private readonly string $directory){if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory))throw new \RuntimeException("Unable to create asset store: {$directory}");}
 public function import(string $id,string $source,string $alt=''):array{if(!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/i',$id))throw new \InvalidArgumentException('Asset ID contains unsafe characters.');$real=realpath($source);if($real===false||!is_file($real))throw new \InvalidArgumentException('Asset source does not exist.');$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($real);$extension=self::MIME_EXTENSIONS[$mime]??null;if($extension===null)throw new \InvalidArgumentException("Unsupported asset type: {$mime}");$name=$id.'.'.$extension;$destination=rtrim($this->directory,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$name;if(!copy($real,$destination))throw new \RuntimeException('Unable to copy asset.');return ['type'=>str_starts_with($mime,'image/')?'image':'font','src'=>'assets/media/'.$name,'storage_path'=>$destination,'mime_type'=>$mime,'alt'=>$alt,'sha256'=>hash_file('sha256',$destination)];}
 public function export(array $assets):array{$files=[];foreach($assets as $id=>$asset){$path=(string)($asset['storage_path']??'');$real=realpath($path);$root=realpath($this->directory);if($real===false||$root===false||!str_starts_with($real,$root.DIRECTORY_SEPARATOR))throw new \RuntimeException("Invalid stored asset: {$id}");$target=(string)($asset['src']??'');if(str_contains($target,'..')||str_starts_with($target,'/'))throw new \RuntimeException("Unsafe asset target: {$target}");$files[$target]=(string)file_get_contents($real);}ksort($files);return $files;}
}
