<?php

declare(strict_types=1);

use KartonyWisnik\DemoGuard\DemoCompany;
use KartonyWisnik\DemoGuard\GuardedAction;
use KartonyWisnik\DemoGuard\Limits;
use KartonyWisnik\DemoGuard\MadeUpVisitor;
use KartonyWisnik\DemoGuard\Shelves;
use KartonyWisnik\DemoGuard\Watchlist;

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
        'actionValidateOrder',
        'displayBanner',
        'displayBusinessAccountEntry',
        'displayCheckoutBeforeConfirmation',
        'displayFooterAfter',
    ];
    /** The longest request a page needs. A list of products for a company may come as a file. */
    private const MOST_BYTES = 65536;
    private const MOST_BYTES_OF_A_LIST = 307200;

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
        $controller = $params['controller']::class;
        $mostBytes = $controller === 'BusinessaccountsOrderModuleFrontController' ? self::MOST_BYTES_OF_A_LIST : self::MOST_BYTES;
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $mostBytes) {
            $this->refuse(413);
        }
        $action = Watchlist::actionOf($controller, $_GET + $_POST, (int) $this->context->customer->id > 0);
        if ($action && !(new Limits())->allow($action)) {
            header('Retry-After: 3600');
            $this->refuse(429);
        }
    }

    /** One order may take the whole shelf, and the next visitor would see an empty shop. */
    public function hookActionValidateOrder(): void
    {
        Shelves::fill();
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
            $visitor = MadeUpVisitor::ofShop();
            Media::addJsDef(['demoguard' => [
                'person' => $visitor['person'],
                'mailbox' => $visitor['mailbox'],
                'fill' => $this->trans('Fill it in for me', [], 'Modules.Demoguard.Shop'),
                'explanation' => $this->trans('The company is made up. We fill in made-up details, you tick the consent boxes, choose a delivery option and make a test payment.', [], 'Modules.Demoguard.Shop'),
            ]]);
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

    public function hookDisplayCheckoutBeforeConfirmation(): string
    {
        return $this->fetch('module:demoguard/views/templates/hook/missing.tpl');
    }

    public function hookDisplayBusinessAccountEntry(): string
    {
        if (!DemoCompany::isPossible() || $this->context->customer->isLogged()) {
            return '';
        }
        $this->context->smarty->assign('demo_company_url', $this->context->link->getModuleLink($this->name, 'company'));

        return $this->fetch('module:demoguard/views/templates/hook/company.tpl');
    }

    /** The script of the checkout shows only errors that come with a successful status. */
    private function refuse(int $status): never
    {
        $isCheckoutStep = str_starts_with($this->context->controller::class, Watchlist::CHECKOUT_STEPS);
        http_response_code($isCheckoutStep ? 200 : $status);
        header('Content-Type: ' . ($isCheckoutStep ? 'application/json' : 'text/plain') . '; charset=utf-8');
        exit($isCheckoutStep ? json_encode(['success' => false, 'errors' => [$this->refusal()]]) : $this->refusal());
    }

    public function refusal(): string
    {
        return $this->trans('This demo shop has reached its limit for this hour. Please try again in the next one.', [], 'Modules.Demoguard.Shop');
    }
}
