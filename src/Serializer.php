<?php
namespace App;

use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * Minimal serializer factory to be used by web-auth/webauthn-lib v5.
 * Composer must install symfony/serializer via dependencies if needed.
 */
class SerializerFactory {
    public static function create(): SerializerInterface {
        $normalizers = [new ObjectNormalizer()];
        $encoders = [new JsonEncoder()];
        return new Serializer($normalizers, $encoders);
    }
}
