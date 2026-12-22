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
class NoRawRequestInputInControllersRule implements Rule
{
    private const array FORBIDDEN_METHODS = [
        'all',
        'except',
        'file',
        'get',
        'input',
        'only',
        'post',
        'query',
        'str',
        'string',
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
        $class = $scope->getClassReflection();

        if ($class === null || !str_starts_with($class->getName(), 'App\\Http\\Controllers\\')) {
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
        ) {
            $type = $scope->getType($node->var);

            if (
                (new ObjectType(Request::class))->isSuperTypeOf($type)->yes()
                && !(new ObjectType(FormRequest::class))->isSuperTypeOf($type)->yes()
            ) {
                return [$this->error($class->getDisplayName(), "{$node->name->toLowerString()}()", $node->getStartLine())];
            }
        }

        return [];
    }

    private function error(string $controller, string $call, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message("Controller {$controller} must not read raw HTTP input via {$call}.")
            ->identifier('app.noRawRequestInputInControllers')
            ->line($line)
            ->tip('Validate HTTP input in a dedicated FormRequest class and inject it into the controller method.')
            ->build();
    }
}
