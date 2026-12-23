<?php

declare(strict_types=1);

/*
 * Lecture des fichiers de langue du client Dofus (dialog_fr_*.swf, quests_fr_*.swf, npc_fr_*.swf).
 *
 * Ces fichiers ne contiennent qu'un script ActionScript 1 (balises DoAction) qui remplit des variables :
 *   D.q[386] = "Bonjour #1, je suis l'assistant d'Otomaï..." ;  D.a[397] = "Demander potion pour l'île des wabbits" ;
 *   Q.q[18] = "Wogew l'hewmite" ; Q.s[...] = {n:..., d:..., r:[...]} ; Q.o[...] = {t:..., p:[...]} ; Q.t[...] = "Ramener à #1 : x#3 #2" ;
 *   N.d[119] = {n:"...", a:[...]} ; N.a[3] = "Parler".
 * On exécute ce script avec une petite machine à pile qui ne connaît que les instructions utilisées par ces fichiers.
 * Toute instruction inconnue est comptée et remontée (rien n'est ignoré en silence).
 */

final class QoAvmObject
{
    /** @var array */
    public $props = [];
}

function qo_swf_body(string $path): string
{
    $raw = @file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException(sprintf('Fichier SWF illisible : %s', $path));
    }
    if (strlen($raw) < 8) {
        throw new RuntimeException(sprintf('Fichier SWF trop court : %s', $path));
    }

    $signature = substr($raw, 0, 3);
    if ($signature === 'CWS') {
        if (!function_exists('gzuncompress')) {
            throw new RuntimeException('Extension PHP zlib absente : impossible de lire un SWF compressé (activer zlib dans php.ini).');
        }
        $body = @gzuncompress(substr($raw, 8));
        if ($body === false) {
            throw new RuntimeException(sprintf('Décompression du SWF impossible : %s', $path));
        }
        return $body;
    }
    if ($signature === 'FWS') {
        return substr($raw, 8);
    }

    throw new RuntimeException(sprintf('Ce fichier n\'est pas un SWF (signature « %s ») : %s', $signature, $path));
}

/**
 * Exécute les balises DoAction du SWF et retourne les variables globales créées,
 * converties en tableaux PHP, avec la liste des instructions non lues.
 *
 * @return array{globals: array, unknownOps: array}
 */
function qo_swf_read_globals(string $path): array
{
    $body = qo_swf_body($path);
    $length = strlen($body);

    // En-tête : rectangle (taille variable), fréquence (2 octets), nombre d'images (2 octets).
    $nbits = ord($body[0]) >> 3;
    $pos = intdiv(5 + 4 * $nbits + 7, 8) + 4;

    $globals = [];
    $unknown = [];

    while ($pos + 2 <= $length) {
        $header = unpack('v', substr($body, $pos, 2))[1];
        $pos += 2;
        $code = $header >> 6;
        $tagLength = $header & 0x3F;
        if ($tagLength === 0x3F) {
            $tagLength = unpack('V', substr($body, $pos, 4))[1];
            $pos += 4;
        }
        if ($code === 12) { // DoAction
            qo_avm_run(substr($body, $pos, $tagLength), $globals, $unknown);
        }
        $pos += $tagLength;
        if ($code === 0) {
            break;
        }
    }

    $converted = [];
    foreach ($globals as $name => $value) {
        $converted[$name] = qo_avm_to_php($value);
    }

    return ['globals' => $converted, 'unknownOps' => $unknown];
}

function qo_avm_key($key)
{
    if (is_float($key) && floor($key) === $key) {
        return (int) $key;
    }
    if (is_bool($key)) {
        return $key ? 'true' : 'false';
    }
    if ($key === null) {
        return 'undefined';
    }
    return $key;
}

function qo_avm_to_php($value)
{
    if ($value instanceof QoAvmObject) {
        $out = [];
        foreach ($value->props as $key => $item) {
            $out[$key] = qo_avm_to_php($item);
        }
        return $out;
    }
    if (is_float($value) && floor($value) === $value && abs($value) < 2147483647) {
        return (int) $value;
    }
    return $value;
}

function qo_avm_run(string $code, array &$globals, array &$unknown): void
{
    $pool = [];
    $stack = [];
    $registers = [];
    $i = 0;
    $len = strlen($code);

    while ($i < $len) {
        $op = ord($code[$i]);
        $i++;
        if ($op === 0) {
            break;
        }
        $data = '';
        if ($op >= 0x80) {
            $dataLength = unpack('v', substr($code, $i, 2))[1];
            $i += 2;
            $data = (string) substr($code, $i, $dataLength);
            $i += $dataLength;
        }

        switch ($op) {
            case 0x88: // ConstantPool
                $count = unpack('v', substr($data, 0, 2))[1];
                $parts = explode("\0", substr($data, 2));
                $pool = array_slice($parts, 0, $count);
                break;

            case 0x96: // Push
                $j = 0;
                $dl = strlen($data);
                while ($j < $dl) {
                    $type = ord($data[$j]);
                    $j++;
                    switch ($type) {
                        case 0:
                            $end = strpos($data, "\0", $j);
                            $stack[] = substr($data, $j, $end - $j);
                            $j = $end + 1;
                            break;
                        case 1:
                            $stack[] = unpack('g', substr($data, $j, 4))[1];
                            $j += 4;
                            break;
                        case 2:
                        case 3:
                            $stack[] = null;
                            break;
                        case 4:
                            $register = ord($data[$j]);
                            $stack[] = $registers[$register] ?? null;
                            $j++;
                            break;
                        case 5:
                            $stack[] = ord($data[$j]) !== 0;
                            $j++;
                            break;
                        case 6:
                            $stack[] = unpack('e', substr($data, $j + 4, 4) . substr($data, $j, 4))[1];
                            $j += 8;
                            break;
                        case 7:
                            $value = unpack('V', substr($data, $j, 4))[1];
                            if ($value >= 0x80000000) {
                                $value -= 0x100000000;
                            }
                            $stack[] = $value;
                            $j += 4;
                            break;
                        case 8:
                            $stack[] = $pool[ord($data[$j])] ?? null;
                            $j++;
                            break;
                        case 9:
                            $stack[] = $pool[unpack('v', substr($data, $j, 2))[1]] ?? null;
                            $j += 2;
                            break;
                        default:
                            $unknown['push-' . $type] = ($unknown['push-' . $type] ?? 0) + 1;
                            $j = $dl;
                    }
                }
                break;

            case 0x1C: // GetVariable
                $name = array_pop($stack);
                $stack[] = $globals[(string) $name] ?? null;
                break;

            case 0x1D: // SetVariable
            case 0x3C: // DefineLocal
                $value = array_pop($stack);
                $name = array_pop($stack);
                $globals[(string) $name] = $value;
                break;

            case 0x4E: // GetMember
                $key = qo_avm_key(array_pop($stack));
                $object = array_pop($stack);
                $stack[] = ($object instanceof QoAvmObject) ? ($object->props[$key] ?? null) : null;
                break;

            case 0x4F: // SetMember
                $value = array_pop($stack);
                $key = qo_avm_key(array_pop($stack));
                $object = array_pop($stack);
                if ($object instanceof QoAvmObject) {
                    $object->props[$key] = $value;
                } else {
                    $unknown['setmember-sans-objet'] = ($unknown['setmember-sans-objet'] ?? 0) + 1;
                }
                break;

            case 0x40: // NewObject
                array_pop($stack); // nom du constructeur (Object, Array)
                $argc = (int) array_pop($stack);
                $object = new QoAvmObject();
                for ($k = 0; $k < $argc; $k++) {
                    $object->props[$k] = array_pop($stack);
                }
                $stack[] = $object;
                break;

            case 0x42: // InitArray
                $count = (int) array_pop($stack);
                $object = new QoAvmObject();
                for ($k = 0; $k < $count; $k++) {
                    $object->props[$k] = array_pop($stack);
                }
                $stack[] = $object;
                break;

            case 0x43: // InitObject
                $count = (int) array_pop($stack);
                $object = new QoAvmObject();
                for ($k = 0; $k < $count; $k++) {
                    $value = array_pop($stack);
                    $key = qo_avm_key(array_pop($stack));
                    $object->props[$key] = $value;
                }
                $stack[] = $object;
                break;

            case 0x47: // Add2
            case 0x21: // StringAdd
                $right = array_pop($stack);
                $left = array_pop($stack);
                if (is_string($left) || is_string($right) || $op === 0x21) {
                    $stack[] = (string) $left . (string) $right;
                } else {
                    $stack[] = (float) $left + (float) $right;
                }
                break;

            case 0x17: // Pop
                array_pop($stack);
                break;

            case 0x87: // StoreRegister
                $registers[ord($data[0])] = end($stack);
                break;

            case 0x52: // CallMethod (System.security.allowDomain au début du fichier)
                array_pop($stack);
                array_pop($stack);
                $argc = (int) array_pop($stack);
                for ($k = 0; $k < $argc; $k++) {
                    array_pop($stack);
                }
                $stack[] = null;
                break;

            case 0x3D: // CallFunction
                array_pop($stack);
                $argc = (int) array_pop($stack);
                for ($k = 0; $k < $argc; $k++) {
                    array_pop($stack);
                }
                $stack[] = null;
                break;

            default:
                $label = sprintf('0x%02X', $op);
                $unknown[$label] = ($unknown[$label] ?? 0) + 1;
        }
    }
}
