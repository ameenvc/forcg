<?php
namespace App\Services;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Html;
class DocumentExport
{
 public function html(string $html, bool $browser = false): string
 {
     $images = [];
     $prefix = 'CGIMG'.bin2hex(random_bytes(8));
     $html = preg_replace_callback(GovernanceImages::TAG, function ($match) use (&$images, $prefix, $browser) {
         $dom = new \DOMDocument;
         $old = libxml_use_internal_errors(true);
         $dom->loadHTML($match[0], LIBXML_NONET);
         libxml_clear_errors();
         libxml_use_internal_errors($old);
         $node = $dom->getElementsByTagName('img')->item(0);
         $path = $node ? $this->image($node->getAttribute('src')) : null;
         $size = $path ? @getimagesize($path) : false;
         if (!$size) return '<p>[Image retained in original document]</p>';

         $source = $path;
         if ($browser) {
             $bytes = @file_get_contents($path);
             if ($bytes === false) return '<p>[Image retained in original document]</p>';
             $source = 'data:'.$size['mime'].';base64,'.base64_encode($bytes);
         }
         $scale = min(1, 450 / max(1, $size[0]), 620 / max(1, $size[1]));
         $token = $prefix.count($images);
         $images[$token] = '<img src="'.e($source).'" width="'.max(1, (int) round($size[0] * $scale))
             .'" height="'.max(1, (int) round($size[1] * $scale)).'" alt="'.e($node->getAttribute('alt') ?: 'Document image').'" />';
         return $token;
     }, $html);

     $html = app(DocumentContentRecognition::class)->safeMarkup($html);
     return strtr(str_replace('<br>', '<br />', $html), $images);
 }
 private function instructionWidths(string $html):string{
  $dom=new \DOMDocument;$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8"><div id="instruction-root">'.$html.'</div>',LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$table=$dom->getElementsByTagName('table')->item(0);if(!$table)return $html;
  $table->setAttribute('style','width:100%;table-layout:fixed');$table->setAttribute('width','100%');$xpath=new \DOMXPath($dom);
  foreach ($xpath->query('./thead/tr|./tbody/tr|./tr', $table) as $row) {
      $cells = $xpath->query('./th|./td', $row);
      $widths = [2 => [25, 75], 3 => [10, 22, 68]][$cells->length] ?? [];
      foreach ($widths as $index => $width) {
          $cell = $cells->item($index);
          $cell->setAttribute('width', $width . '%');
          $cell->setAttribute('style', 'width:' . $width . '%;vertical-align:top;word-wrap:break-word');
      }
  }
  $root=$dom->getElementById('instruction-root');$result='';foreach($root->childNodes as $child)$result.=$dom->saveHTML($child);return preg_replace('~<(br|img|col)\b([^>]*?)/?>~i','<$1$2 />',$result);
 }
 private function image(string $src): ?string
 {
     $src = html_entity_decode(trim($src), ENT_QUOTES, 'UTF-8');
     if (preg_match('~^data:image/(?:png|jpe?g|gif|webp);base64,([A-Za-z0-9+/=\s]+)$~i', $src, $matches)) {
         if (strlen($matches[1]) > 8500000) return null;
         $bytes = base64_decode($matches[1], true);
         return $bytes === false ? null : $this->storeExportImage($bytes);
     }

     $images = app(GovernanceImages::class);
     $filename = $images->filename($src);
     if ($filename !== null) {
         $path = $images->path($filename);
         if (!$path) return null;
         if (@getimagesize($path)['mime'] !== 'image/webp') return $path;
         $bytes = @file_get_contents($path);
         return $bytes === false ? null : $this->storeExportImage($bytes);
     }

     $parts = parse_url($src);
     if ($parts === false || (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true))) {
         return null;
     }
     $publicDisk = config('filesystems.disks.public');
     $hosts = array_filter([
         parse_url((string) config('app.url'), PHP_URL_HOST),
         parse_url((string) config('app.asset_url'), PHP_URL_HOST),
         parse_url((string) ($publicDisk['url'] ?? ''), PHP_URL_HOST),
         request()->getHost(),
     ]);
     if (isset($parts['host']) && !in_array(strtolower($parts['host']), array_map('strtolower', $hosts), true)) return null;

     $urlPath = rawurldecode($parts['path'] ?? '');
     if (strpos($urlPath, "\0") !== false) return null;
     $roots = [public_path(), storage_path('app/document-imports'), storage_path('app/document-export-media')];
     if (preg_match('~/user/doc/content-import/preview/([a-f0-9-]{36})$~', $urlPath, $matches) &&
         \Illuminate\Support\Facades\Schema::hasTable('document_content_imports')) {
         $import = \Illuminate\Support\Facades\DB::table('document_content_imports')->where('id', $matches[1])->first();
         $path = $import ? realpath(storage_path('app/'.$import->stored_path)) : null;
     } else {
         $path = !isset($parts['host']) && !isset($parts['scheme']) && is_file($urlPath)
             ? realpath($urlPath)
             : realpath(public_path(ltrim($urlPath, '/')));
     }

     if (!$path || !is_file($path) || !is_readable($path) || filesize($path) > 6000000) return null;
     foreach ($roots as $base) {
         $root = realpath($base);
         if (!$root || strpos($path, $root.DIRECTORY_SEPARATOR) !== 0) continue;
         $info = @getimagesize($path);
         if (!$info || $info[0] * $info[1] > 16000000) return null;
         if ($info['mime'] === 'image/webp') {
             $bytes = @file_get_contents($path);
             return $bytes === false ? null : $this->storeExportImage($bytes);
         }
         return in_array($info['mime'], ['image/png', 'image/jpeg', 'image/gif'], true) ? $path : null;
     }

     return null;
 }

 private function storeExportImage(string $bytes): ?string
 {
     $info = @getimagesizefromstring($bytes);
     $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'png'];
     if (!$info || $info[0] * $info[1] > 16000000 || !isset($extensions[$info['mime']])) return null;

     $dir = storage_path('app/document-export-media');
     $path = $dir.'/'.hash('sha256', $bytes).'.'.$extensions[$info['mime']];
     if (is_readable($path)) return $path;
     if ($info['mime'] === 'image/webp') {
         if (!function_exists('imagecreatefromstring')) return null;
         $image = @imagecreatefromstring($bytes);
         if (!$image) return null;
         imagesavealpha($image, true);
         ob_start();
         $written = imagepng($image);
         $bytes = ob_get_clean();
         imagedestroy($image);
         if (!$written) return null;
     }
     if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) return null;
     $temporary = @tempnam($dir, 'image-');
     if (!$temporary) return null;
     try {
         return @file_put_contents($temporary, $bytes) === strlen($bytes) && @rename($temporary, $path) ? $path : null;
     } finally {
         if (is_file($temporary)) @unlink($temporary);
     }
 }

 public function plain($value):string{return html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/li|\/div|\/tr|\/td|\/th)\s*>/i',"\n",(string)$value)),ENT_QUOTES,'UTF-8');}
 public function download(array $report,string $format){
  $report+=['reference'=>'','subtitle'=>'','facts'=>[],'sections'=>[]];$brand=app(ExportBranding::class)->resolve();$name=trim(preg_replace('/[^A-Za-z0-9_-]+/','-',$report['title'].' '.$report['reference']),'-')?:'document';
  $embedImages = in_array($format, ['pdf', 'print'], true);
  foreach ($report['sections'] as &$section) {
      $section['rendered'] = $this->html($section['html'] ?? '<p>'.nl2br(e($section['text'] ?? '')).'</p>', $embedImages);
      if (!empty($section['instruction_table'])) $section['rendered'] = $this->instructionWidths($section['rendered']);
      if (!empty($section['image'])) $section['rendered'] .= $this->html('<img src="'.e($section['image']).'" alt="Attached image">', $embedImages);
  }
  unset($section);
  foreach($report['sections'] as $part)if(count($part['headings']??[])>5)$report['landscape']=true;
  if ($format === 'excel') return $this->excel($report);
  if ($format === 'print') {
      return response()->view('user.document.export', compact('report', 'brand') + ['print' => true])
          ->header('Cache-Control', 'private, no-store');
  }
  if ($format === 'pdf') {
      return $this->pdf($report, $brand, $name);
  }
  abort_unless($format==='word',404);\PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);$word=new PhpWord;$word->setDefaultFontName('Calibri');$word->setDefaultFontSize(10);$word->setDefaultParagraphStyle(['spaceAfter'=>100]);$word->getDocInfo()->setCreator($brand['name']?:config('app.name'))->setCompany($brand['name']?:config('app.name'))->setTitle($report['title']);$section=$word->addSection(['orientation'=>!empty($report['landscape'])?'landscape':'portrait','marginTop'=>1100,'marginBottom'=>1000,'marginLeft'=>900,'marginRight'=>900]);$header=$section->addHeader();if($brand['path'])$header->addImage($brand['path'],['width'=>min(110,42*$brand['width']/max(1,$brand['height'])),'height'=>min(42,110*$brand['height']/max(1,$brand['width']))]);$header->addText($brand['name']?:config('app.name'),['bold'=>true,'size'=>12,'color'=>'243D60']);$section->addText($report['title'],['bold'=>true,'size'=>22,'color'=>'243D60']);$section->addText(trim($report['reference'].' · '.$report['subtitle'],' ·'),['color'=>'61728B']);$section->addText('Exported '.now()->timezone('Asia/Riyadh')->format('d M Y H:i').' · Asia/Riyadh',['size'=>9,'color'=>'61728B']);
  if($report['facts'])$this->table($section,['Item','Details'],array_map(function($label,$value){return [$label,$value];},array_keys($report['facts']),array_values($report['facts'])));
  foreach($report['sections'] as $part){$section->addText($part['title'],['bold'=>true,'size'=>14,'color'=>'243D60'],['spaceBefore'=>200,'keepNext'=>true]);if(trim(strip_tags($part['rendered']))!==''||strpos($part['rendered'],'<img')!==false)Html::addHtml($section,$part['rendered'],false,false);if(isset($part['headings'])){if($part['rows'])$this->table($section,$part['headings'],$part['rows']);else $section->addText('No records available.');}}
  $this->wrapTables($section);
  $section->addFooter()->addPreserveText(($brand['name']?:config('app.name')).' · {PAGE} / {NUMPAGES}',['size'=>8,'color'=>'61728B']);$path=tempnam(storage_path('app'),'document-export-');try{IOFactory::createWriter($word,'Word2007')->save($path);}catch(\Throwable $e){@unlink($path);throw $e;}return response()->download($path,$name.'.docx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
 }
 private function pdf(array $report, array $brand, string $name)
 {
     $flow = app(DocumentPdfFlow::class);
     foreach ($report['sections'] as &$section) {
         $section['rendered'] = $flow->render($section['rendered'], !empty($section['instruction_table']));
     }
     unset($section);
     $pdf = \PDF::loadView('user.document.export', compact('report', 'brand') + ['print' => false])
         ->setPaper('a4', !empty($report['landscape']) ? 'landscape' : 'portrait')
         ->setOptions(['isRemoteEnabled' => false, 'chroot' => base_path()]);
     if (PHP_VERSION_ID >= 80000) {
         // Dompdf 0.8 calls round('auto') on default stacking values, including generated frames.
         $pdf->getDomPDF()->setCallbacks([['event' => 'begin_frame', 'f' => static function (array $event) {
             foreach ($event['frame']->get_children() as $child) {
                 $name = $child->get_node()->nodeName;
                 $child->get_style()->z_index = in_array($name, ['header', 'footer'], true) ? 1 : 0;
             }
         }]]);
     }

     $pdf->output();
     $dompdf = $pdf->getDomPDF();
     $canvas = $dompdf->getCanvas();
     $canvas->page_text($canvas->get_width() - 92, $canvas->get_height() - 31,
         'Page {PAGE_NUM}', $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.39, 0.45, 0.55]);
     return $pdf->download($name.'.pdf')->header('Cache-Control', 'private, no-store');
 }

 private function excel(array $report)
 {
     $rows = [['Section / field', 'Details']];
     $drawings = [];
     foreach ($report['facts'] as $label => $value) {
         $this->excelRows($rows, $label, (string) $value);
     }
     foreach ($report['sections'] as $section) {
         $this->excelRows($rows, $section['title'], $this->plain($section['html'] ?? $section['text'] ?? ''));
         if (isset($section['headings'])) {
             $rows[] = [$section['title'], implode(' | ', $section['headings'])];
             foreach ($section['rows'] as $row) {
                 $this->excelRows($rows, $section['title'], implode(' | ', array_map([$this, 'plain'], $row)));
             }
         }
         preg_match_all(GovernanceImages::TAG, $section['rendered'], $matches);
         foreach ($matches[0] as $img) {
             if (preg_match('/\ssrc="([^"]+)"/i', $img, $source)) {
                 $drawings[count($rows)] = html_entity_decode($source[1], ENT_QUOTES, 'UTF-8');
                 $rows[] = [$section['title'], ''];
             }
         }
     }

     abort_if(count($rows) > 5000, 422, 'Export fewer rows at a time.');
     $title = mb_substr(trim($report['title'].' '.$report['reference']), 0, 190);
     return app(\App\Http\Controllers\BrandedExportController::class)->downloadSpreadsheet($title, $rows, $drawings);
 }

 private function wrapTables($container){foreach($container->getElements() as $element){if($element instanceof \PhpOffice\PhpWord\Element\Table){$element->getStyle()->setWidth(5000)->setUnit('pct')->setLayout('fixed');foreach($element->getRows() as $index=>$row){$row->getStyle()->setCantSplit(false);if($index===0)$row->getStyle()->setTblHeader(true);foreach($row->getCells() as $cell){$cell->getStyle()->setNoWrap(false);$this->wrapTables($cell);}}}elseif(method_exists($element,'getElements'))$this->wrapTables($element);}}
 private function table($section,array $headers,array $rows){$table=$section->addTable(['borderSize'=>4,'borderColor'=>'DCE3EF','cellMargin'=>110,'width'=>5000,'unit'=>'pct']);$table->addRow(null,['tblHeader'=>true]);foreach($headers as $heading)$table->addCell(null,['noWrap'=>false])->addText((string)$heading,['bold'=>true,'size'=>10]);foreach($rows as $row){$table->addRow(null,['cantSplit'=>false]);foreach($row as $value)$table->addCell(null,['noWrap'=>false])->addText($this->plain($value),['size'=>10]);}}
 private function excelRows(array &$rows,string $title,string $text){$text=trim($text);if($text===''){$rows[]=[$title,''];return;}foreach(explode("\n",$text) as $line){while(mb_strlen($line)>450){$rows[]=[$title,mb_substr($line,0,450)];$line=mb_substr($line,450);}$rows[]=[$title,$line];}}
}
