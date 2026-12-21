<?php

namespace Tests\PHPStan;

use Illuminate\Container\Attributes\Scoped;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeUtils;
use Symfony\Component\HttpFoundation\Request;

/** @implements Rule<InClassMethodNode> */
class NoRequestConstructorInjectionRule implements Rule
{
    public function __construct(private ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    /**
     * @param  InClassMethodNode  $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $methodReflection = $node->getMethodReflection();

        if ($methodReflection->getName() !== '__construct') {
            return [];
        }

        $classReflection = $node->getClassReflection();

        if ($classReflection->isAnonymous() || !str_starts_with($classReflection->getName(), 'App\\')) {
            return [];
        }

        foreach ($classReflection->getAttributes() as $attribute) {
            if ($attribute->getName() === Scoped::class) {
                return [];
            }
        }

        $paramsByName = [];

        foreach ($node->getOriginalNode()->params as $param) {
            if ($param->var instanceof Node\Expr\Variable && is_string($param->var->name)) {
                $paramsByName[$param->var->name] = $param;
            }
        }

        $errors = [];

        foreach ($methodReflection->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                $className = $this->findRequestClassName($parameter->getType());

                if ($className === null) {
                    continue;
                }

                $line = isset($paramsByName[$parameter->getName()])
                    ? $paramsByName[$parameter->getName()]->getStartLine()
                    : $node->getStartLine();

                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Non-scoped class %s must not constructor-inject %s.',
                    $classReflection->getDisplayName(),
                    $className,
                ))
                    ->identifier('app.noRequestConstructorInjection')
                    ->line($line)
                    ->tip('Pass the request to the method, call request() at execution time, or mark the class #[Scoped] if it holds per-request state.')
                    ->build();
            }
        }

        return $errors;
    }

    private function findRequestClassName(Type $type): string|null
    {
        foreach (TypeUtils::flattenTypes($type) as $flattenedType) {
            foreach ($flattenedType->getObjectClassNames() as $className) {
                if ($this->reflectionProvider->hasClass($className)
                    && $this->reflectionProvider->getClass($className)->is(Request::class)) {
                    return $className;
                }
            }
        }

        return null;
    }
}
