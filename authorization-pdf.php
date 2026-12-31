<?php
/**
 * Builds the completed "Short Notice Booking Authorization" PDF from the form fields.
 * Used by send-authorization.php. Works on PHP 5.4 and newer, no extra libraries.
 */

// Converts text to the character set of the PDF's built-in Helvetica font.
function auth_pdf_text($text)
{
    $out = function_exists('iconv') ? @iconv('UTF-8', 'CP1252//TRANSLIT', $text) : false;
    if ($out === false) {
        $out = preg_replace('/[^\x20-\x7E]/u', '?', $text);
    }
    return $out;
}

// Width of a text at size 1.
function auth_pdf_width($text)
{
    static $w = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    $sum = 0;
    for ($i = 0, $n = strlen($text); $i < $n; $i++) {
        $c = ord($text[$i]) - 32;
        $sum += isset($w[$c]) ? $w[$c] : 667; // accented letters: safe upper value
    }
    return $sum / 1000;
}

function auth_pdf_line($text, $x, $y, $size)
{
    return sprintf("BT /F1 %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n", $size, $x, $y, addcslashes($text, '\\()'));
}

// Writes a value inside a field box. Long values get smaller, then go on two lines.
function auth_pdf_field($text, $x, $y, $width)
{
    $text = auth_pdf_text($text);
    $room = $width - 12;
    $full = auth_pdf_width($text);
    $size = $full > 0 ? min(11, $room / $full) : 11;
    if ($size >= 8) {
        return auth_pdf_line($text, $x + 6, $y + 12 - $size * 0.35, $size);
    }
    for ($size = 9; $size > 3; $size -= 0.25) {
        $cut = 0;
        $space = 0;
        for ($i = 1, $n = strlen($text); $i <= $n && auth_pdf_width(substr($text, 0, $i)) * $size <= $room; $i++) {
            $cut = $i;
            if ($i < $n && $text[$i] === ' ') {
                $space = $i;
            }
        }
        foreach (array_filter([$space, $cut]) as $at) {
            $rest = ltrim(substr($text, $at));
            if (auth_pdf_width($rest) * $size <= $room) {
                return auth_pdf_line(substr($text, 0, $at), $x + 6, $y + 13.6, $size) . auth_pdf_line($rest, $x + 6, $y + 4.2, $size);
            }
        }
    }
    return auth_pdf_line($text, $x + 6, $y + 9, 3);
}

function build_authorization_pdf(array $d)
{
    // The page design, taken from Cat_Eye_Preauthorization.pdf
    $page = <<<'PAGE'
1 0 0 1 0 0 cm  BT /F1 12 Tf 14.4 TL ET
.003922 .035294 .215686 rg
n 0 694 612 98 re f*
.066667 .419608 .560784 rg
n 0 694 612 5 re f*
1 1 1 rg
BT /F2 11 Tf 13.2 TL ET
BT 1 0 0 1 43 764 Tm (CAT EYE OUTFITTER) Tj T* ET
1 1 1 rg
BT /F2 23 Tf 27.6 TL ET
BT 1 0 0 1 43 737 Tm (Short Notice Booking Authorization) Tj T* ET
.854902 .917647 .945098 rg
BT /F1 10 Tf 12 TL ET
BT 1 0 0 1 43 717 Tm (Credit card preauthorization agreement | Cancellation policy, Section 5) Tj T* ET
.003922 .035294 .215686 rg
BT /F2 12 Tf 14.4 TL ET
BT 1 0 0 1 43 671 Tm (1. Booking and cardholder details) Tj T* ET
.72549 .807843 .85098 RG
.6 w
n 43 664 m 569 664 l S
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 43 645 Tm (Cardholder full name) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 43.4 612.4 255.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 313 645 Tm (Email address) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 313.4 612.4 255.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 43 592 Tm (Fishing date\(s\)) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 43.4 559.4 255.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 313 592 Tm (Telephone) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 313.4 559.4 255.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 43 539 Tm (Authorized maximum amount) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 43.4 506.4 179.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 237 539 Tm (Currency \(CAD/USD\)) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 237.4 506.4 115.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 367 539 Tm (Card last four digits only) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 367.4 506.4 201.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 12 Tf 14.4 TL ET
BT 1 0 0 1 43 484 Tm (2. Authorization and payment terms) Tj T* ET
.72549 .807843 .85098 RG
.6 w
n 43 477 m 569 477 l S
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 459 Tm (I authorize Cat Eye Outfitter to place a temporary credit card hold up to the amount stated above to secure the) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 445.5 Tm (fishing dates listed on this agreement.) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 426 Tm (Full payment is due in cash before departure. Upon receipt of cash payment, Cat Eye Outfitter will release the hold.) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 412.5 Tm (My card issuer determines when the released funds become available.) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 393 Tm (If I cancel within the applicable short notice cancellation period or fail to appear, I authorize Cat Eye Outfitter to) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 379.5 Tm (capture the amount permitted under Section 5, not exceeding the authorized maximum. Any amount captured) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 366 Tm (becomes a credit valid for one year from the charge date, subject to the cancellation policy.) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 346.5 Tm (If Cat Eye Outfitter cancels for unsafe conditions, no cancellation charge applies and the hold will be released. I) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 43 333 Tm (acknowledge that I have received and agree to the applicable cancellation policy.) Tj T* ET
.003922 .035294 .215686 rg
BT /F2 12 Tf 14.4 TL ET
BT 1 0 0 1 43 312.5 Tm (3. Cardholder consent) Tj T* ET
.72549 .807843 .85098 RG
.6 w
n 43 305.5 m 569 305.5 l S
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 43.4 281.9 13.2 13.2 re B*
Q
.227451 .270588 .376471 rg
BT /F1 10.2 Tf 12.24 TL ET
BT 1 0 0 1 66 284.5 Tm (I agree to the terms above and authorize the stated transaction.) Tj T* ET
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 43 261.5 Tm (Typed full name \(electronic signature\)) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 43.4 228.9 353.2 23.2 re B*
Q
.003922 .035294 .215686 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 411 261.5 Tm (Date signed) Tj T* ET
q
1 0 0 1 0 0 cm
.8 w
.72549 .807843 .85098 RG
.929412 .968627 .980392 rg
n 411.4 228.9 157.2 23.2 re B*
Q
.929412 .968627 .980392 rg
n
51 151.5 m
561 151.5 l
565.4224 151.5 569 155.0776 569 159.5 c
569 203.5 l
569 207.9224 565.4224 211.5 561 211.5 c
51 211.5 l
46.5776 211.5 43 207.9224 43 203.5 c
43 159.5 l
43 155.0776 46.5776 151.5 51 151.5 c
h
f*
.003922 .035294 .215686 rg
BT /F2 10 Tf 12 TL ET
BT 1 0 0 1 54 196.5 Tm (Submitted online) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 9.5 Tf 11.4 TL ET
BT 1 0 0 1 54 182.5 Tm (Completed and sent from cateyefishing.com on @@RECEIVED@@ UTC. Questions? Call 1-888-228-3933 or email:) Tj T* ET
.066667 .419608 .560784 rg
BT /F2 9.5 Tf 11.4 TL ET
BT 1 0 0 1 54 169.5 Tm (cateyeoutfitter@cateyeoutfitter.com) Tj T* ET
.701961 .14902 .117647 rg
BT /F2 9 Tf 10.8 TL ET
BT 1 0 0 1 54 156.5 Tm (Your reservation is not secured until the credit card preauthorization has been processed.) Tj T* ET
.227451 .270588 .376471 rg
BT /F1 9 Tf 10.8 TL ET
BT 1 0 0 1 43 30 Tm (Cat Eye Outfitter  |  1-888-228-3933  |  cateyefishing.com) Tj T* ET
 
PAGE;
    $page = str_replace('@@RECEIVED@@', $d['received'], $page) . "\n.003922 .035294 .215686 rg\n"
        . auth_pdf_field($d['name'], 43, 612, 256)
        . auth_pdf_field($d['email'], 313, 612, 256)
        . auth_pdf_field($d['dates'], 43, 559, 256)
        . auth_pdf_field($d['phone'], 313, 559, 256)
        . auth_pdf_field($d['amount'], 43, 506, 180)
        . auth_pdf_field($d['currency'], 237, 506, 116)
        . auth_pdf_field($d['last4'], 367, 506, 202)
        . auth_pdf_field($d['signature'], 43, 228.5, 354)
        . auth_pdf_field($d['signed'], 411, 228.5, 158)
        . "q .003922 .035294 .215686 RG 1.8 w 1 J 1 j 46.4 288.6 m 49.2 285.4 l 54 292 l S Q\n"; // consent tick

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
        '<< /Length ' . strlen($page) . " >>\nstream\n" . $page . "\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Title (Short Notice Booking Authorization) /Author (Cat Eye Outfitter) >>',
    ];
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $xref = "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($objects as $i => $object) {
        $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    return $pdf . $xref . "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R /Info 7 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF\n";
}
