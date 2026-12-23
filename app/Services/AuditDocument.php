<?php
namespace App\Services;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
/** Common company-branded document presentation for audit PDF and real DOCX exports. */
class AuditDocument
{
 public function download(array $report,string $format){
  $brand=app(ExportBranding::class)->resolve();$report+=['reference'=>'','subtitle'=>'','facts'=>[],'sections'=>[]];$filename=preg_replace('/[^A-Za-z0-9_-]+/','-',trim($report['title'].' '.$report['reference']));
  if($format==='csv')return response()->streamDownload(function()use($report,$brand){$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$safe=function($value){$value=(string)$value;return preg_match('/^[=+@\-\t\r]/',$value)?"'".$value:$value;};fputcsv($out,array_map($safe,['Company',$brand['name'],'Logo',$brand['url']??'']));fputcsv($out,[$report['title']]);if($report['subtitle'])fputcsv($out,array_map($safe,['Scope',$report['subtitle']]));foreach($report['facts'] as $label=>$value)fputcsv($out,array_map($safe,[$label,$value]));foreach($report['sections'] as $part)if(isset($part['headings'])){fputcsv($out,$part['headings']);foreach($part['rows'] as $row)fputcsv($out,array_map($safe,$row));}fclose($out);},$filename.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  if($format==='pdf')return \PDF::loadView('user.audit.document',compact('report','brand'))->setPaper('a4',!empty($report['landscape'])?'landscape':'portrait')->download($filename.'.pdf')->header('Cache-Control','private, no-store');
  abort_unless($format==='word',404);\PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);$word=new PhpWord();$word->setDefaultFontName('Calibri');$word->setDefaultFontSize(10);$word->setDefaultParagraphStyle(['spaceAfter'=>100]);
  $section=$word->addSection(['orientation'=>!empty($report['landscape'])?'landscape':'portrait','marginTop'=>900,'marginBottom'=>900,'marginLeft'=>850,'marginRight'=>850]);$header=$section->addHeader();
  if($brand['path'])$header->addImage($brand['path'],['width'=>min(100,40*$brand['width']/max(1,$brand['height'])),'height'=>min(40,100*$brand['height']/max(1,$brand['width']))]);
  $header->addText($brand['name']?:config('app.name'),['bold'=>true,'size'=>12,'color'=>'243D60']);$section->addText($report['title'],['bold'=>true,'size'=>22,'color'=>'243D60']);$section->addText(trim($report['reference'].' · '.$report['subtitle'],' ·'),['color'=>'61728B']);$section->addText('Exported '.now()->format('d M Y H:i').' · '.config('app.timezone'),['size'=>9,'color'=>'61728B']);
  if($report['facts'])$this->table($section,['Item','Recorded value'],array_map(function($label,$value){return [$label,$value];},array_keys($report['facts']),array_values($report['facts'])));
  foreach($report['sections'] as $part){$section->addText($part['title'],['bold'=>true,'size'=>13,'color'=>'243D60'],['spaceBefore'=>180,'keepNext'=>true]);if(isset($part['text']))$section->addText($this->plain($part['text']));if(!empty($part['image'])){$size=getimagesize($part['image']);$width=min(460,$size[0]);$section->addImage($part['image'],['width'=>$width,'height'=>$width*$size[1]/$size[0],'alignment'=>'center']);}if(isset($part['headings'])){if($part['rows'])$this->table($section,$part['headings'],$part['rows'],!empty($part['fitToPage']));else $section->addText($part['empty']??'No records match these filters.');}}
  $section->addFooter()->addPreserveText('{PAGE} / {NUMPAGES}',['size'=>9,'color'=>'61728B'],['alignment'=>'right']);$path=tempnam(storage_path('app'),'audit-report-');try{IOFactory::createWriter($word,'Word2007')->save($path);}catch(\Throwable $e){@unlink($path);throw $e;}return response()->download($path,$filename.'.docx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
 }
 private function plain($value){return html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/li|\/div)\s*>/i',"\n",(string)$value)),ENT_QUOTES,'UTF-8');}
 private function table($section, array $headers, array $rows, bool $fitToPage = false)
 {
     $style = ['borderSize' => 4, 'borderColor' => 'DCE3EF', 'cellMargin' => 100, 'width' => 5000, 'unit' => 'pct'];
     $width = null;
     if ($fitToPage) {
         $style['layout'] = \PhpOffice\PhpWord\Style\Table::LAYOUT_FIXED;
         $page = $section->getStyle();
         $width = (int) floor(($page->getPageSizeW() - $page->getMarginLeft() - $page->getMarginRight()) / max(1, count($headers)));
     }
     $table = $section->addTable($style);
     $table->addRow(null, ['tblHeader' => true]);
     foreach ($headers as $label) {
         $table->addCell($width, ['noWrap' => false])->addText($label, ['bold' => true, 'color' => '243D60']);
     }
     foreach ($rows as $row) {
         $table->addRow();
         foreach ($row as $value) {
             $table->addCell($width, ['noWrap' => false])->addText($this->plain($value), ['size' => 10]);
         }
     }
 }
}
