<?php

namespace Tests\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FuncCall> */
class NoNativeSleepRule implements Rule
{
    private const array FORBIDDEN_FUNCTIONS = [
        'sleep',
        'time_nanosleep',
        'time_sleep_until',
        'usleep',
    ];

    public function __construct(private ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @param  FuncCall  $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Node\Name || !$this->reflectionProvider->hasFunction($node->name, $scope)) {
            return [];
        }

        $function = $this->reflectionProvider->getFunction($node->name, $scope)->getName();

        if (!in_array($function, self::FORBIDDEN_FUNCTIONS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message("Native {$function}() cannot be faked in tests.")
                ->identifier('app.noNativeSleep')
                ->tip('Use Illuminate\Support\Sleep, e.g. Sleep::for(5)->seconds().')
                ->build(),
        ];
    }
}
