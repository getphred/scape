<?php

declare(strict_types=1);

namespace Eyrie\Compiler;

use Eyrie\Parser\Node\RootNode;
use Eyrie\Parser\Node\TextNode;
use Eyrie\Parser\Node\ExpressionNode;
use Eyrie\Parser\Node\IfNode;
use Eyrie\Parser\Node\ForeachNode;
use Eyrie\Parser\Node\LoopNode;
use Eyrie\Parser\Node\ExtendsNode;
use Eyrie\Parser\Node\BlockNode;
use Eyrie\Parser\Node\SuperNode;
use Eyrie\Parser\Node\IncludeNode;
use Eyrie\Parser\Node\ComponentNode;

class Compiler
{
    private ?string $layout = null;
    private array $blocks = [];
    private bool $isLayout = false;

    public function compile(RootNode|array $node): string
    {
        $php = "";
        
        if ($node instanceof RootNode) {
            $php .= "<?php\n\n";
            $php .= "\$blocks = [];\n";
            $children = $node->children;
            $this->layout = null; // Reset for each compilation
        } else {
            $children = $node;
        }

        foreach ($children as $child) {
            if ($child instanceof TextNode) {
                $php .= $this->compileText($child);
            } elseif ($child instanceof ExpressionNode) {
                $php .= $this->compileExpression($child);
            } elseif ($child instanceof IfNode) {
                $php .= $this->compileIf($child);
            } elseif ($child instanceof ForeachNode) {
                $php .= $this->compileForeach($child);
            } elseif ($child instanceof LoopNode) {
                $php .= $this->compileLoop($child);
            } elseif ($child instanceof ExtendsNode) {
                $this->layout = $child->layout;
            } elseif ($child instanceof BlockNode) {
                $php .= $this->compileBlock($child);
            } elseif ($child instanceof SuperNode) {
                $php .= $this->compileSuper($child);
            } elseif ($child instanceof IncludeNode) {
                $php .= $this->compileInclude($child);
            } elseif ($child instanceof ComponentNode) {
                $php .= $this->compileComponent($child);
            }
        }

        if ($node instanceof RootNode && $this->layout !== null) {
            $php .= sprintf(
                "\nreturn ['layout' => %s, 'blocks' => \$blocks];\n",
                var_export($this->layout, true)
            );
        }

        return $php;
    }

    private function compileBlock(BlockNode $node): string
    {
        $blockCtx = "[]";
        if (!empty($node->context)) {
            $blockCtx = "[\n";
            foreach ($node->context as $name => $value) {
                if (is_array($value) && isset($value['expr'])) {
                    // Check if it's a literal string already
                    $expr = trim($value['expr']);
                    if (preg_match('/^["\'].*["\']$/', $expr)) {
                        $blockCtx .= sprintf("  '%s' => %s,\n", $name, $expr);
                    } else {
                        $blockCtx .= sprintf("  '%s' => %s,\n", $name, $this->transformExpression($expr));
                    }
                } else {
                    $blockCtx .= sprintf("  '%s' => %s,\n", $name, var_export($value, true));
                }
            }
            $blockCtx .= "]";
        }

        $body = $this->compile($node->body);

        return sprintf(
            "\$this->registerBlock('%s', %s, function(array \$context) {\n" .
            "%s});\n" .
            "if (!isset(\$this->renderedBlocks['%s'])) {\n" .
            "  echo \$this->renderBlock('%s', function() use (\$context) {\n" .
            "%s  }, \$context);\n" .
            "}\n",
            $node->name,
            $blockCtx,
            $body,
            $node->name,
            $node->name,
            $body
        );
    }

    private function compileText(TextNode $node): string
    {
        return sprintf("echo %s;\n", var_export($node->content, true));
    }

    private function compileExpression(ExpressionNode $node): string
    {
        $transformed = $this->transformExpression($node->expression);
        
        foreach ($node->filters as $filter) {
            $args = "";
            if (!empty($filter['args'])) {
                $args = ", " . implode(', ', array_map(function($arg) {
                    return $this->transformExpression($arg);
                }, $filter['args']));
            }
            $transformed = sprintf("\$this->applyFilter('%s', %s%s)", $filter['name'], $transformed, $args);
        }
        
        return sprintf("echo \$this->escape(%s);\n", $transformed);
    }

    private function compileIf(IfNode $node): string
    {
        $condition = $this->transformExpression($node->condition);
        
        $php = sprintf("if (%s) {\n%s}", $condition, $this->compile($node->body));
        
        foreach ($node->elseifs as $elseif) {
            $elseifCond = $this->transformExpression($elseif['condition']);
            $php .= sprintf(" elseif (%s) {\n%s}", $elseifCond, $this->compile($elseif['body']));
        }
        
        if ($node->else !== null) {
            $php .= sprintf(" else {\n%s}", $this->compile($node->else));
        }
        
        return $php . "\n";
    }

    private function compileForeach(ForeachNode $node): string
    {
        $items = $this->transformExpression($node->items);
        $item = $node->item;
        
        return sprintf(
            "foreach (%s as \$context['%s']) {\n%s}\n",
            $items,
            $item,
            $this->compile($node->body)
        );
    }

    private function compileLoop(LoopNode $node): string
    {
        $from = $this->transformExpression($node->from);
        $to = $this->transformExpression($node->to);
        
        return sprintf(
            "\$loop_length = count(range(%s, %s));\n" .
            "\$loop_index = 0;\n" .
            "foreach (range(%s, %s) as \$i) {\n" .
            "  \$context['loop'] = [\n" .
            "    'index' => \$loop_index,\n" .
            "    'first' => \$loop_index === 0,\n" .
            "    'last' => \$loop_index === \$loop_length - 1,\n" .
            "    'length' => \$loop_length\n" .
            "  ];\n" .
            "  %s\n" .
            "  \$loop_index++;\n" .
            "}\n",
            $from, $to, $from, $to,
            $this->compile($node->body)
        );
    }

    private function compileSuper(SuperNode $node): string
    {
        return "echo \$this->parentBlock;\n";
    }

    private function compileInclude(IncludeNode $node): string
    {
        return sprintf(
            "echo \$this->doRender(%s, \$context);\n",
            var_export($node->template, true)
        );
    }

    private function compileComponent(ComponentNode $node): string
    {
        $props = "[\n";
        foreach ($node->props as $name => $value) {
            if (is_array($value) && isset($value['expr'])) {
                $props .= sprintf("  '%s' => %s,\n", $name, $this->transformExpression($value['expr']));
            } else {
                $props .= sprintf("  '%s' => %s,\n", $name, var_export($value, true));
            }
        }
        $props .= "]";

        return sprintf(
            "echo \$this->renderComponent(%s, %s);\n",
            var_export($node->name, true),
            $props
        );
    }

    private function transformExpression(string $expression): string
    {
        $expression = trim($expression);
        
        // Handle literal strings (double quotes)
        if (str_starts_with($expression, '"') && str_ends_with($expression, '"')) {
            return var_export(substr($expression, 1, -1), true);
        }
        // Handle literal strings (single quotes)
        if (str_starts_with($expression, "'") && str_ends_with($expression, "'")) {
            return var_export(substr($expression, 1, -1), true);
        }

        // Handle numeric literals
        if (is_numeric($expression)) {
            return $expression;
        }

        // Handle basic boolean/null literals
        if (in_array(strtolower($expression), ['true', 'false', 'null'])) {
            return strtolower($expression);
        }

        // Handle function calls (e.g. "greet('Junie')")
        if (preg_match('/^([a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)\s*\((.*)\)$/', $expression, $matches)) {
            $helperName = $matches[1];
            $argsStr = trim($matches[2]);
            
            $argList = [];
            if ($argsStr !== '') {
                // Split arguments by comma, but try to avoid splitting inside quotes
                $parts = preg_split('/,(?=(?:[^\'"]*[\'"][^\'"]*[\'"])*[^\'"]*$)/', $argsStr);
                foreach ($parts as $part) {
                    $argList[] = $this->transformExpression(trim($part));
                }
            }
            
            return sprintf("\$this->callHelper('%s'%s)", $helperName, $argList ? ', ' . implode(', ', $argList) : '');
        }

        // Handle simple identifiers (e.g. "show", "user.name")
        if (preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*(\.[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)*$/', $expression)) {
            // Check if it's actually a string literal that we missed (though we should have caught it above)
            $parts = explode('.', $expression);
            $base = array_shift($parts);
            
            $transformed = sprintf("(\$context['%s'] ?? null)", $base);
            
            foreach ($parts as $part) {
                $transformed = sprintf("(\$this->access(%s, '%s'))", $transformed, $part);
            }
            
            return $transformed;
        }

        return $expression;
    }
}
