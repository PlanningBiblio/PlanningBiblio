<?php

namespace App\Twig;

use App\Planno\Helper\HolidayHelper;
use App\Planno\Helper\HourHelper;
use App\Service\AbsenceReasonLabel;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

include_once(__DIR__ . '/../../legacy/Common/function.php');
include_once(__DIR__ . '/../../legacy/Class/class.planningFunctions.php');

class AppExtension extends AbstractExtension
{

    private $blacklistedTags = ['script'];

    public function __construct(
        private AbsenceReasonLabel $absenceReasonLabel,
        private ?TranslatorInterface $translator = null,
        private ?RequestStack $requestStack = null,
    ) {
    }

    /**
     * URL of the application for the current request (scheme, host and base path)
     */
    private function currentBaseUrl(): string
    {
        $request = $this->requestStack?->getCurrentRequest();

        return $request ? $request->getUriForPath('') : '';
    }

    /**
     * @return array
    */
    public function getFilters()
    {
        return [
            new TwigFilter('absenceReason', [$this, 'absenceReason'], ['is_safe' => ['html']]),
            new TwigFilter('datefull', [$this, 'dateFull'], ['is_safe' => ['html']]),
            new TwigFilter('datefr', [$this, 'dateFr']),
            new TwigFilter('dateOrNull', [$this, 'dateOrNull']),
            new TwigFilter('dateOrTime', [$this, 'dateOrTime']),
            new TwigFilter('digit', [$this, 'digit']),
            new TwigFilter('hours', [$this, 'hours']),
            new TwigFilter('hour_from_his', [$this, 'hourFromHis']),
            new TwigFilter('hoursToDays', [$this, 'hoursToDays']),
            new TwigFilter('raw_black_listed', [$this, 'htmlFilter'], ['is_safe' => ['html']]),
            new TwigFilter('sites', [$this, 'sites']),
            new TwigFilter('time', [$this, 'time']),
        ];
    }

    /**
    * @return array
    */
    public function getFunctions()
    {
        return [
            new TwigFunction('config', [$this, 'getConfig']),
            new TwigFunction('siteName', [$this, 'siteName']),
            new TwigFunction('userCan', [$this, 'userCan']),
            new TwigFunction('itemIsActive', [$this, 'itemIsActive']),
            new TwigFunction('menuIsActive', [$this, 'menuIsActive']),
            new TwigFunction('colspan', [$this, 'colspan']),
        ];
    }

    /**
     * Reason of an absence (see App\Service\AbsenceReasonLabel):
     * - reason details instead of the reason if the parameter Absences-ShowReasonDetails is enabled;
     * - comment of the absence after the reason, instead of the reason, or in a tooltip behind a symbol,
     *   depending on Absences-CommentReasons, Absences-CommentDisplay and Absences-CommentViews.
     * Truncated texts are followed by "…"; the full text is available in a tooltip
     * (mouse, keyboard focus, touch) and for screen readers.
     *
     * @param array<string, mixed>|\App\Entity\Absence $absence
     * @param string|null                               $view    Screen: calendar, planning or attendees
     */
    public function absenceReason($absence, ?string $view = null): string
    {
        if (!is_array($absence) && !$absence instanceof \App\Entity\Absence) {
            return '';
        }

        $label = $this->absenceReasonLabel->format($absence, null, $view);
        $reason = $this->truncatedText($label);
        $comment = $label['comment'];

        if ($comment === null) {
            return $reason;
        }

        switch ($label['display']) {
            case AbsenceReasonLabel::DISPLAY_REPLACE:
                return $this->truncatedText($comment, 'absence-comment');

            case AbsenceReasonLabel::DISPLAY_ICON:
                $full = $this->escape($comment['full']);
                $name = $this->escape($this->translator
                    ? $this->translator->trans('Comment: %comment%', ['%comment%' => $comment['full']])
                    : 'Comment: ' . $comment['full']);

                return $reason . ' <button type="button" class="btn btn-link p-0 align-baseline absence-comment-icon" title="' . $full . '" aria-label="' . $name . '">'
                    . '<span aria-hidden="true">ⓘ</span></button>';

            default:
                return $reason . ' : ' . $this->truncatedText($comment, 'absence-comment');
        }
    }

    /**
     * Text, or truncated text with the full text in a tooltip and for screen readers.
     *
     * @param array{label: string, full: string, truncated: bool} $text
     */
    private function truncatedText(array $text, string $class = 'absence-reason'): string
    {
        if (!$text['truncated']) {
            return $this->escape($text['label']);
        }

        return '<span class="' . $class . '" tabindex="0" title="' . $this->escape($text['full']) . '">'
            . '<span aria-hidden="true">' . $this->escape($text['label']) . '</span>'
            . '<span class="visually-hidden">' . $this->escape($text['full']) . '</span>'
            . '</span>';
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function dateFull($date, bool $day = true, bool $year = true)
    {
        return dateAlpha($date, $day, $year);
    }

    public function dateFr($date): ?string
    {
        return dateFr($date, true);
    }

    public function dateOrNull($date, $format): ?string
    {
        if (empty($date)) {
            return null;
        }

        return $date->format($format);
    }

    public function dateOrTime($date, $format): ?string
    {
        if (empty($date)) {
            return null;
        }

        $now = new \DateTime();
        $today = \DateTime::createFromFormat('Y-m-d H:i:s', $now->format('Y-m-d 00:00:00'));

        if ($date >= $today) {
            $format = substr($format, strpos($format, ' '));
        }

        return $date->format($format);
    }

    public function digit($number, $digits): string
    {
        return sprintf('%0' . $digits . 'd', $number);
    }

    public function hours($hours)
    {
        if ($hours) {
            return heure4($hours);
        }

        return '';
    }

    public function hourFromHis($hours): string
    {
        if ($hours) {
            return heure3($hours);
        }

        return '';
    }

    public function userCan($right, $site = 0): bool
    {
        $droits = $GLOBALS['droits'];

        return in_array( $right + $site, $droits );
    }

    public function siteName($site = 1)
    {
        $config = $GLOBALS['config'];

        if (!empty($config['Multisites-site' . $site])) {
            return $config['Multisites-site' . $site];
        }

        return '';
    }

    public function hoursToDays($hours, $perso_id): string
    {
        $holiday_helper = new HolidayHelper();
        if ($hours && $perso_id) {
            return $holiday_helper->hoursToDays($hours, $perso_id) .'j';
        }

        return '';
    }

    public function getConfig($key = null)
    {
        $config = $GLOBALS['config'];

        // Request all config parameters.
        if ( !isset($key) ) {
            //filter some paremeters for safety.
            unset($config['CAS-CACert']);
            unset($config['LDAP-Password']);
            unset($config['Mail-Password']);
            unset($config['Mail-Signature']);
            unset($config['Planning-AppelDispoMessage']);

            foreach ($config as $key => $value) {
                if (is_array($value)) {
                    unset($config[$key]);
                }
            }

            return $config;
        }

        if ( !isset($config[$key]) ) {
            return null;
        }

        return $config[$key];
    }

    public function itemIsActive($itemUrl, $requestedUrl, $session): bool
    {
        $baseUrl = $this->currentBaseUrl();
        $url = $baseUrl . '/' . $itemUrl;
        $site = $session->get('site');

        // Handle Planning's menu

        // If URL ends with a date or /week check site 
        if (preg_match('/([0-9]+)(\/[0-9]{4}((-[0-9]{2}){2})|\/week)/', $requestedUrl)) {
            return $url === ($baseUrl . '/' . $site);
        }

        // If URL ends with site number
            if (preg_match('/(.+)(\/[0-9]{1})/', $requestedUrl, $match) and $match[1]===$baseUrl) {
            return $url === $requestedUrl;
        }

        // if URL empty
        if ($requestedUrl===($baseUrl . '/')) {
            return $url === ($baseUrl . '/' . $site);
        }

        // Specific case for /absence/add
        if (preg_match('/absence\/add/', $requestedUrl)) {
            return $url === $requestedUrl;
        }

        // Specific case for /comptime/add
        if (preg_match('/comptime\/add/', $requestedUrl)) {
            return $url === $requestedUrl;
        }

        // Specific case for /holiday-info/add
        if (preg_match('/holiday-info\/add/', $requestedUrl)) {
            return $url === ($baseUrl . '/holiday-info');
        }

        // Specific case for /holiday?recup=1
        if (preg_match('/holiday\?recup=1/', $requestedUrl)) {
            return $url === ($baseUrl . '/holiday/?recup=1') ;
        }

        // Find the level-up URL for all routes ending in 'add' or in any number for edit
        if (preg_match('/(.+?)(-.+)?\/add/', $requestedUrl, $match) or preg_match('/(.+?)(-.+)?(\/[0-9]+)/', $requestedUrl, $match)) {
            return $url === $match[1];
        }

        // Find the origin URL without the route parameters     
        if (preg_match('/^([^?]*)/', $requestedUrl, $match)) {
            return $url === $match[0];
        }

    }

    public function menuIsActive($menu, $requested_url): bool
    {
        $baseUrl = $this->currentBaseUrl();

        // Handle Planning's menu
        if (empty($menu)) {

            (preg_match('/^([^?]*)/', $requested_url, $match));
            $uri = substr($match[0], strlen($baseUrl));

            return (bool) preg_match('/^(\/([0-9]+\/)?[0-9]{4}(-[0-9]{2}){2}|\/week|\/|\/[0-9]+)$/', $uri);
        }

        if(strpos($requested_url, "{$baseUrl}/$menu") !== false){
            return true;
        }

        // Handle specific admin menu
        if ($menu == 'admin') {
            $admin_pages = array(
                'skill', 'agent', 'position',
                'model', 'framework', 'closingday',
                'workinghour', 'config', 'detached', 'notification');

            foreach ($admin_pages as $page) {
                if(strpos($requested_url, "{$baseUrl}/$page") !== false){
                    return true;
                }
            }
        }

        if ($menu == 'holiday') {
            if (strpos($requested_url, 'holiday') !== false) {
                return true;
            }
            if (strpos($requested_url, 'comptime') !== false) {
                return true;
            }
            if (strpos($requested_url, 'overtime') !== false) {
                return true;
            }
        }

        return false;
    }

    public function htmlFilter($html)
    {
	if (!$html)
	  return $html;

        foreach ($this->blacklistedTags as $tag) {
            $html = preg_replace("/<$tag.*?>(.*)?<\/$tag>/im","$1",$html);
        }

        return $html;
    }

    public function colspan($start, $end) {
        return nb30($start, $end);
    }

    public function sites($sites): string
    {
        if (!is_array($sites)) {
            return '';
        }

        $config = $GLOBALS['config'];

        $displayedSites = [];
        foreach ($sites as $site) {
            $displayedSites[] = $config['Multisites-site' . $site];
        }

        return implode(', ', $displayedSites);
    }

    public function time($time): string
    {
        if (is_numeric($time)) {
            $hourHelper = new HourHelper();
            $time = $hourHelper->decimalToHoursMinutes($time);
            return $time['as_string'];
        }

        return $time;
    }
}
