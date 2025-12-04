<?php
/*
 * FPDF - PHP class to generate PDF files
 * Implementación simplificada para generar PDFs básicos
 */

class FPDF
{
    const VERSION = '1.85';
    
    protected $currentpage;
    protected $n;
    protected $offsets;
    protected $buffer;
    protected $pages;
    protected $state;
    protected $compress;
    protected $k;
    protected $userunit = 'mm';
    protected $w;
    protected $h;
    protected $wpt;
    protected $hpt;
    protected $cur_orientation;
    protected $cur_rotation;
    protected $standard_fonts;
    protected $fonts;
    protected $fontfiles;
    protected $diffs;
    protected $images;
    protected $links;
    protected $fontfamily;
    protected $fontstyle;
    protected $fontsize;
    protected $fontsizetpt;
    protected $underline;
    protected $strikeout;
    protected $x;
    protected $y;
    protected $lasth;
    protected $line_width;
    protected $ws;
    protected $core_fonts;
    protected $page_break_trigger;
    protected $l;
    protected $t;
    protected $r;
    protected $b;
    protected $pageh;
    protected $pagew;
    protected $drawcolor;
    protected $fillcolor;
    protected $textcolor;
    protected $colorFlag;
    
    public function __construct($orientation = 'P', $unit = 'mm', $size = 'A4')
    {
        $this->state = 0;
        $this->currentpage = 0;
        $this->n = 2;
        $this->offsets = array();
        $this->buffer = '';
        $this->pages = array();
        $this->images = array();
        $this->links = array();
        $this->compress = function_exists('gzcompress');
        
        $this->k = 2.834645669291339;
        if ($unit == 'pt') $this->k = 1;
        elseif ($unit == 'cm') $this->k = 10;
        elseif ($unit == 'in') $this->k = 72;
        else $this->k = 2.834645669291339;
        
        $this->userunit = $unit;
        
        $this->core_fonts = array(
            'courier', 'helvetica', 'times', 'symbol', 'zapfdingbats'
        );
        
        $this->fonts = array();
        $this->fontfiles = array();
        $this->diffs = array();
        $this->fontfamily = '';
        $this->fontstyle = '';
        $this->fontsize = 0;
        $this->underline = false;
        $this->strikeout = false;
        $this->x = 0;
        $this->y = 0;
        $this->lasth = 0;
        $this->line_width = 0.567;
        $this->ws = 0;
        
        $this->drawcolor = '0 G';
        $this->fillcolor = '0 g';
        $this->textcolor = '0 g';
        $this->colorFlag = false;
        
        $sizemap = array(
            'A3' => array(841.89, 1190.55),
            'A4' => array(595.28, 841.89),
            'A5' => array(419.53, 595.28),
            'Letter' => array(612, 792),
            'Legal' => array(612, 1008)
        );
        
        if (is_array($size)) {
            $this->w = $size[0] * $this->k;
            $this->h = $size[1] * $this->k;
        } else {
            if (isset($sizemap[strtoupper($size)])) {
                $size = $sizemap[strtoupper($size)];
                $this->w = $size[0] * $this->k;
                $this->h = $size[1] * $this->k;
            }
        }
        
        $this->wpt = $this->w;
        $this->hpt = $this->h;
        $this->cur_orientation = $orientation;
        if ($orientation == 'P' || $orientation == 'Portrait') {
            $this->pagew = $this->w;
            $this->pageh = $this->h;
        } else {
            $this->pagew = $this->h;
            $this->pageh = $this->w;
        }
        $this->cur_rotation = 0;
        
        $this->l = 10 * $this->k;
        $this->t = 10 * $this->k;
        $this->r = 10 * $this->k;
        $this->b = 10 * $this->k;
        $this->page_break_trigger = ($this->pageh - $this->b) * 0.9;
        
        $this->AddPage();
    }
    
    public function AddPage($orientation = '')
    {
        if ($this->state == 0) $this->Open();
        
        $family = $this->fontfamily;
        $style = $this->fontstyle;
        $fontsize = $this->fontsize;
        
        if ($this->currentpage > 0) {
            $this->pages[$this->currentpage] = $this->buffer;
            $this->buffer = '';
        }
        
        $this->currentpage++;
        $this->pages[$this->currentpage] = '';
        $this->state = 2;
        
        if ($orientation == '') $orientation = $this->cur_orientation;
        if ($orientation == 'P' || $orientation == 'Portrait') {
            $this->pagew = $this->w;
            $this->pageh = $this->h;
        } else {
            $this->pagew = $this->h;
            $this->pageh = $this->w;
        }
        
        $this->x = $this->l;
        $this->y = $this->t;
        $this->page_break_trigger = ($this->pageh - $this->b) * 0.9;
        
        if ($family) $this->SetFont($family, $style, $fontsize);
        $this->_out('BT /F1 12 Tf ET');
    }
    
    public function SetFont($family, $style = '', $size = 0)
    {
        $family = strtolower($family);
        if ($family == '') $family = $this->fontfamily;
        if ($family == 'arial') $family = 'helvetica';
        
        $style = strtoupper($style);
        
        if (strpos($style, 'U') !== false) {
            $this->underline = true;
            $style = str_replace('U', '', $style);
        } else {
            $this->underline = false;
        }
        
        if ($style == 'IB') $style = 'BI';
        
        if ($size == 0) $size = $this->fontsize;
        
        $this->fontfamily = $family;
        $this->fontstyle = $style;
        $this->fontsize = $size;
        $this->fontsizetpt = $size * $this->k;
    }
    
    public function SetFontSize($size)
    {
        if ($this->fontsize == $size) return;
        $this->fontsize = $size;
        $this->fontsizetpt = $size * $this->k;
    }
    
    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        $k = $this->k;
        if ($this->y + $h > $this->page_break_trigger) {
            $this->AddPage($this->cur_orientation);
        }
        
        if ($w == 0) $w = $this->pagew - $this->r - $this->x;
        
        $s = '';
        if ($fill || $border == 1) {
            if ($fill) {
                $s .= sprintf('%.2F %.2F %.2F %.2F re f ', $this->x*$k, ($this->pageh-$this->y)*$k, $w*$k, -$h*$k);
            }
            if ($border == 1) {
                $s .= sprintf('%.2F %.2F %.2F %.2F re S ', $this->x*$k, ($this->pageh-$this->y)*$k, $w*$k, -$h*$k);
            }
        }
        
        if ($txt != '') {
            if ($align == 'R') $tx = $this->x + $w - $this->l;
            elseif ($align == 'C') $tx = $this->x + $w / 2;
            else $tx = $this->x + $this->l;
            
            $s .= sprintf('BT /F1 %.2F Tf %.2F %.2F Td (%s) Tj ET ', $this->fontsizetpt, $tx*$k, ($this->pageh-$this->y-$h/2)*$k, $this->_escape($txt));
        }
        
        if ($s) $this->_out($s);
        
        $this->lasth = $h;
        if ($ln == 2) $this->x = $this->l;
        else $this->x += $w;
        
        if ($ln == 1) {
            $this->y += $h;
            $this->x = $this->l;
        } elseif ($ln == 2) {
            $this->y += $h;
        }
    }
    
    public function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false)
    {
        if ($w == 0) $w = $this->pagew - $this->r - $this->x;
        
        $cw = $this->GetStringWidth(' ');
        if ($cw <= 0) $cw = 1;
        $wmax = $w - 2;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        $b = $border ? 1 : 0;
        $dh = $h / 2;
        $x = $this->x;
        $y = $this->y;
        $prevgotopage = $this->currentpage;
        
        while ($nb > 0) {
            $l = 1;
            $ns = 0;
            $nl = false;
            while ($l < $nb) {
                $c = $s[$l];
                if ($c == "\n") {
                    $nl = true;
                    break;
                }
                if ($c == ' ') $ns = $l;
                $l++;
                if ($this->GetStringWidth(substr($s, 0, $l)) > $wmax) break;
            }
            if ($nl) {
                $l = strpos($s, "\n");
            }
            if ($ns > 0 && ($l == $nb || $s[$l] == "\n")) {
                $l = $ns + 1;
            }
            $this->Cell($w, $h, substr($s, 0, $l - 1), $b, 2, $align, $fill);
            $l = ($s[$l] == "\n") ? $l + 1 : $l;
            $s = substr($s, $l);
            $nb -= $l;
            if ($this->currentpage != $prevgotopage) {
                $x = $this->l;
                $prevgotopage = $this->currentpage;
            }
        }
    }
    
    public function Ln($h = null)
    {
        $this->x = $this->l;
        if (is_string($h)) {
            $this->y += $this->lasth;
        } else {
            $this->y += $h;
        }
    }
    
    public function GetStringWidth($s)
    {
        $s = (string)$s;
        $cw = array(
            'i' => 278, 'j' => 278, 'l' => 278, 'm' => 889, 'r' => 333, 't' => 278, 'u' => 556, 'v' => 556,
            'w' => 833, 'x' => 556, 'z' => 500, 'A' => 667, 'B' => 667, 'C' => 667, 'D' => 722, 'E' => 667,
            'F' => 611, 'G' => 778, 'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833,
            'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722,
            'V' => 667, 'W' => 944, 'X' => 667, 'Y' => 667, 'Z' => 611, 'a' => 500, 'b' => 556, 'c' => 444,
            'd' => 556, 'e' => 444, 'f' => 333, 'g' => 500, 'h' => 556
        );
        
        $w = 0;
        foreach (str_split($s) as $i => $c) {
            if (isset($cw[$c])) {
                $w += $cw[$c];
            } else {
                $w += 600;
            }
        }
        return $w * $this->fontsize / 1000;
    }
    
    public function SetDrawColor($r, $g = null, $b = null)
    {
        if (($r == 0 && $g == 0 && $b == 0) || ($g === null)) {
            $this->drawcolor = sprintf('%.3F G', $r / 255);
        } else {
            $this->drawcolor = sprintf('%.3F %.3F %.3F RG', $r / 255, $g / 255, $b / 255);
        }
    }
    
    public function SetFillColor($r, $g = null, $b = null)
    {
        if (($r == 0 && $g == 0 && $b == 0) || ($g === null)) {
            $this->fillcolor = sprintf('%.3F g', $r / 255);
        } else {
            $this->fillcolor = sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255);
        }
    }
    
    public function SetTextColor($r, $g = null, $b = null)
    {
        if (($r == 0 && $g == 0 && $b == 0) || ($g === null)) {
            $this->textcolor = sprintf('%.3F g', $r / 255);
        } else {
            $this->textcolor = sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255);
        }
    }
    
    public function Line($x1, $y1, $x2, $y2)
    {
        $this->_out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1 * $this->k, ($this->pageh - $y1) * $this->k, $x2 * $this->k, ($this->pageh - $y2) * $this->k));
    }
    
    public function Rect($x, $y, $w, $h, $style = '')
    {
        if ($style == 'F') {
            $op = 'f';
        } elseif ($style == 'FD' || $style == 'DF') {
            $op = 'B';
        } else {
            $op = 'S';
        }
        $this->_out(sprintf('%.2F %.2F %.2F %.2F re %s', $x * $this->k, ($this->pageh - $y) * $this->k, $w * $this->k, -$h * $this->k, $op));
    }
    
    public function Output($dest = '', $name = '')
    {
        if ($this->state < 3) $this->Close();
        
        $pdf = $this->_getpdf();
        
        if ($dest == 'I') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $name . '"');
            echo $pdf;
        } elseif ($dest == 'D') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            echo $pdf;
        } elseif ($dest == 'F') {
            file_put_contents($name, $pdf);
        } else {
            return $pdf;
        }
    }
    
    public function Close()
    {
        if ($this->state == 3) return;
        if ($this->currentpage == 0) $this->AddPage();
        
        $this->pages[$this->currentpage] = $this->buffer;
        $this->buffer = '';
        $this->state = 3;
    }
    
    protected function Open()
    {
        $this->state = 1;
    }
    
    protected function _out($s)
    {
        if ($this->state == 2) {
            $this->buffer .= $s . "\n";
        }
    }
    
    protected function _escape($s)
    {
        $s = str_replace('\\', '\\\\', $s);
        $s = str_replace('(', '\\(', $s);
        $s = str_replace(')', '\\)', $s);
        return $s;
    }
    
    protected function _getpdf()
    {
        $pdf = '%PDF-1.4\n';
        $pdf .= '1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n';
        $pdf .= '2 0 obj<</Type/Pages/Kids[';
        
        for ($i = 1; $i <= $this->currentpage; $i++) {
            $pdf .= ($i + 2) . ' 0 R ';
        }
        
        $pdf .= ']/Count ' . $this->currentpage . '>>endobj\n';
        
        $n = 3;
        for ($i = 1; $i <= $this->currentpage; $i++) {
            $pdf .= $n . ' 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 ' . $this->wpt . ' ' . $this->hpt . ']/Contents ' . ($n + $this->currentpage) . ' 0 R/Resources<</Font<</F1 ' . ($n + 2*$this->currentpage) . ' 0 R>>>>>>endobj\n';
            $n++;
        }
        
        $n = 3 + $this->currentpage;
        for ($i = 1; $i <= $this->currentpage; $i++) {
            $content = (string)$this->pages[$i];
            $pdf .= $n . ' 0 obj<</Length ' . strlen($content) . '>>stream\n' . $content . 'endstream\nendobj\n';
            $n++;
        }
        
        $pdf .= $n . ' 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n';
        
        return $pdf . 'xref\ntrailer<</Size ' . ($n + 1) . '/Root 1 0 R>>\nstartxref\n0\n%%EOF';
    }
}
?>
