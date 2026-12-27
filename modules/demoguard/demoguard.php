<?php

declare(strict_types=1);

use KartonyWisnik\DemoGuard\DemoCompany;
use KartonyWisnik\DemoGuard\GuardedAction;
use KartonyWisnik\DemoGuard\Limits;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class DemoGuard extends Module
{
    private const HOOKS = [
        'actionFrontControllerInitBefore',
        'actionFrontControllerSetMedia',
        'actionOutputHTMLBefore',
        'actionSandboxPaymentBefore',
        'displayBanner',
        'displayBusinessAccountEntry',
        'displayFooterAfter',
    ];
    /** Forms of the core that create something, by controller. */
    private const GUARDED_FORMS = [
        'RegistrationController' => GuardedAction::Account,
        'AuthController' => GuardedAction::Account,
        'PasswordController' => GuardedAction::Message,
        'ContactController' => GuardedAction::Message,
        'BusinessaccountsRegisterModuleFrontController' => GuardedAction::Account,
        'Ps_OnepagecheckoutGuestInitModuleFrontController' => GuardedAction::Account,
    ];

    public function __construct()
    {
        $this->name = 'demoguard';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'helban.dev';
        $this->need_instance = 0;
        $this->controllers = ['company'];
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Demo shop guard', [], 'Modules.Demoguard.Admin');
        $this->description = $this->trans('Limits orders and accounts, deletes what visitors leave after a day and says on every page that this is a demo.', [], 'Modules.Demoguard.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install() && Limits::createTable() && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return Limits::dropTable() && parent::uninstall();
    }

    /** @param array{controller: FrontController} $params */
    public function hookActionFrontControllerInitBefore(array $params): void
    {
        $action = self::GUARDED_FORMS[$params['controller']::class] ?? null;
        if (!$action || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || (new Limits())->allow($action)) {
            return;
        }
        http_response_code(429);
        header('Retry-After: 3600');
        header('Content-Type: text/plain; charset=utf-8');
        exit($this->refusal());
    }

    /** @param array{refusal: ?string} $params the payment stops when somebody puts a reason here */
    public function hookActionSandboxPaymentBefore(array $params): void
    {
        if (!(new Limits())->allow(GuardedAction::Order)) {
            $params['refusal'] = $this->refusal();
        }
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;
        $controller->registerStylesheet('demoguard', 'modules/demoguard/views/css/demo.css');
        if ($controller instanceof OrderController) {
            Media::addJsDef(['demoguard' => ['fill' => $this->trans('Fill in for me', [], 'Modules.Demoguard.Shop')]]);
            $controller->registerJavascript('demoguard-fill', 'modules/demoguard/views/js/fill.js', ['position' => 'bottom', 'priority' => 300]);
        }
    }

    /**
     * Nobody can buy here, so search engines get the products without prices.
     *
     * @param array{html: string} $params
     */
    public function hookActionOutputHTMLBefore(array $params): void
    {
        if (!$this->context->controller instanceof ProductController) {
            return;
        }
        $params['html'] = (string) preg_replace_callback(
            '#(<script type="application/ld\+json">)(.*?)(</script>)#s',
            static function (array $tag): string {
                $facts = json_decode($tag[2], true);
                if (!is_array($facts) || !isset($facts['offers'])) {
                    return $tag[0];
                }
                unset($facts['offers']);

                return $tag[1] . json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . $tag[3];
            },
            $params['html'],
        );
    }

    public function hookDisplayBanner(): string
    {
        return $this->fetch('module:demoguard/views/templates/hook/banner.tpl');
    }

    public function hookDisplayFooterAfter(): string
    {
        return $this->fetch('module:demoguard/views/templates/hook/footer.tpl');
    }

    public function hookDisplayBusinessAccountEntry(): string
    {
        if (!DemoCompany::isPossible() || $this->context->customer->isLogged()) {
            return '';
        }
        $this->context->smarty->assign('demo_company_url', $this->context->link->getModuleLink($this->name, 'company'));

        return $this->fetch('module:demoguard/views/templates/hook/company.tpl');
    }

    public function refusal(): string
    {
        return $this->trans('This is a demo shop and it has had enough for this hour. Come back in the next one.', [], 'Modules.Demoguard.Shop');
    }
}
