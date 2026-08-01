<?php

declare(strict_types=1);

namespace PtePhp\Engine\Lexer;

enum TokenType: string
{
    case TEXT = 'TEXT';
    case EXPRESSION = 'EXPRESSION';
    case COMMENT = 'COMMENT';
    case IF = 'IF';
    case ELSE_IF = 'ELSE_IF';
    case ELSE = 'ELSE';
    case END_IF = 'END_IF';
    case EACH = 'EACH';
    case END_EACH = 'END_EACH';
    case FOR = 'FOR';
    case END_FOR = 'END_FOR';
    case CONTINUE = 'CONTINUE';
    case BREAK = 'BREAK';
    case SWITCH = 'SWITCH';
    case CASE = 'CASE';
    case DEFAULT = 'DEFAULT';
    case FALLTHROUGH = 'FALLTHROUGH';
    case END_SWITCH = 'END_SWITCH';
    case INCLUDE = 'INCLUDE';
    case LAYOUT = 'LAYOUT';
    case SECTION = 'SECTION';
    case END_SECTION = 'END_SECTION';
    case YIELD = 'YIELD';
    case COMPONENT = 'COMPONENT';
    case END_COMPONENT = 'END_COMPONENT';
    case SLOT = 'SLOT';
    case END_SLOT = 'END_SLOT';
    case MODEL = 'MODEL';
    case FIELD = 'FIELD';
    case DISPLAY = 'DISPLAY';
    case EDITOR = 'EDITOR';
    case MACRO = 'MACRO';
    case END_MACRO = 'END_MACRO';
    case CALL = 'CALL';
    case SEPARATOR = 'SEPARATOR';
    case END_SEPARATOR = 'END_SEPARATOR';
    case FRAGMENT = 'FRAGMENT';
    case END_FRAGMENT = 'END_FRAGMENT';
    case MINIFY = 'MINIFY';
    case END_MINIFY = 'END_MINIFY';
    case PAGE = 'PAGE';
    case ATTEMPT = 'ATTEMPT';
    case RECOVER = 'RECOVER';
    case END_ATTEMPT = 'END_ATTEMPT';
    case PWA = 'PWA';
    case HTMX = 'HTMX';
    case HX_ATTR = 'HX_ATTR';
    case ALPINE = 'ALPINE';
    case STATE = 'STATE';
    case ALPINE_ATTR = 'ALPINE_ATTR';
}
