<?php

namespace Tests\PHPStan;

use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Symfony\Component\HttpFoundation\Request;

/** @implements Rule<Node\Expr> */
class NoRawRequestInputRule implements Rule
{
    private const array ALLOWED_CLASSES = [
        // Вызывается из middleware, то есть до FormRequest
        'App\\Domain\\Blade\\Action\\AppendViewSharedVarsAction',
        // В mount() компонентов Livewire нет FormRequest
        'App\\Livewire\\WithGoto',
        // Переносит строку запроса в шаблон списка, а sk разбирает в Sort
        'App\\Action\\Acp\\ApplyIndexGoodsAction',
    ];

    private const array ALLOWED_NAMESPACES = [
        // Выполняются до FormRequest
        'App\\Http\\Middleware\\',
        'App\\Providers\\',
        // Переносят текущую строку запроса в ссылки
        'App\\Utilities\\',
    ];

    private const array FORBIDDEN_METHODS = [
        'all',
        'array',
        'boolean',
        'collect',
        'date',
        'enum',
        'enums',
        'except',
        'exists',
        'file',
        'filled',
        'float',
        'fluent',
        'get',
        'has',
        'input',
        'integer',
        'json',
        'missing',
        'model',
        'modelorfail',
        'models',
        'only',
        'post',
        'query',
        'safe',
        'str',
        'string',
        'validated',
    ];

    public function getNodeType(): string
    {
        return Node\Expr::class;
    }

    /**
     * @param  Node\Expr  $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $scope->getTraitReflection() ?? $scope->getClassReflection();

        if ($class === null || $class->is(FormRequest::class) || !$this->isChecked($class->getName())) {
            return [];
        }

        if (
            $node instanceof FuncCall
            && $node->name instanceof Node\Name
            && $node->name->toLowerString() === 'request'
            && $node->getArgs() !== []
        ) {
            return [$this->error($class->getDisplayName(), 'request()', $node->getStartLine())];
        }

        if (
            $node instanceof MethodCall
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toLowerString(), self::FORBIDDEN_METHODS, true)
            && (new ObjectType(Request::class))->isSuperTypeOf($scope->getType($node->var))->yes()
        ) {
            return [$this->error($class->getDisplayName(), "{$node->name->toString()}()", $node->getStartLine())];
        }

        return [];
    }

    private function error(string $class, string $call, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message("{$class} must not read raw HTTP input via {$call}.")
            ->identifier('app.noRawRequestInput')
            ->line($line)
            ->tip('Validate HTTP input in a dedicated FormRequest class and read its typed properties.')
            ->build();
    }

    private function isChecked(string $class): bool
    {
        return str_starts_with($class, 'App\\')
            && !in_array($class, self::ALLOWED_CLASSES, true)
            && array_all(
                self::ALLOWED_NAMESPACES,
                static fn (string $namespace) => !str_starts_with($class, $namespace),
            );
    }
}
