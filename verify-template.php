<?php
use OCA\Eurooffice\TemplateFields;
$mode = $argv[1];
$xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:sdt><w:sdtPr><w:text/></w:sdtPr><w:sdtContent><w:p><w:r><w:t>before</w:t></w:r></w:p></w:sdtContent></w:sdt></w:body></w:document>';
if ($mode === 'fixture') {
    $z = new ZipArchive();
    $z->open('fixture.docx', ZipArchive::CREATE);
    $z->addFromString('word/document.xml', $xml);
    $size = 3072 * 3072 * 3;
    $bmp = 'BM'.pack('VvvV',54+$size,0,0,54).pack('VVVvvVVVVVV',40,3072,3072,1,24,0,$size,0,0,0,0).random_bytes($size);
    file_put_contents('image.hash',hash('sha256',$bmp));
    $z->addFromString('word/media/image1.bmp',$bmp);
    $z->close();
    exit;
}
require $mode === 'before' ? '/tmp/original.php' : 'lib/TemplateFields.php';
$values = ['ContentControls.ByIndex.0'=>['content'=>'verified']];
if ($mode === 'before') {
    file_put_contents('result.docx', TemplateFields::fill(file_get_contents('fixture.docx'),$values));
} else {
    $input = fopen('fixture.docx','rb');
    file_put_contents('copy.docx',$input);
    fclose($input);
    TemplateFields::fill('copy.docx',$values);
    $result = fopen('copy.docx','rb');
    file_put_contents('result.docx',$result);
    fclose($result);
}
$peak = memory_get_peak_usage(true);
echo "$mode PHP peak: $peak bytes\n";
if ($mode === 'before') file_put_contents('peak.txt',$peak);
elseif ($peak >= (int)file_get_contents('peak.txt')) exit(1);
$z = new ZipArchive();
if ($z->open('result.docx') !== true || !str_contains($z->getFromName('word/document.xml'),'verified') ||
    hash('sha256',$z->getFromName('word/media/image1.bmp')) !== file_get_contents('image.hash')) exit(1);
