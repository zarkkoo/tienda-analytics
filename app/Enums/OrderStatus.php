<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de pago',
            self::Paid => 'Pagado',
            self::Processing => 'Preparando',
            self::Shipped => 'Enviado',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Paid => 'info',
            self::Processing => 'warning',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** Clases Tailwind para la tienda pública. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-gray-100 text-gray-700',
            self::Paid => 'bg-sky-100 text-sky-700',
            self::Processing => 'bg-amber-100 text-amber-800',
            self::Shipped => 'bg-indigo-100 text-indigo-700',
            self::Delivered => 'bg-emerald-100 text-emerald-700',
            self::Cancelled => 'bg-rose-100 text-rose-700',
        };
    }

    /** Pasos del seguimiento de envío (sin el estado cancelado). */
    public static function trackingSteps(): array
    {
        return [self::Paid, self::Processing, self::Shipped, self::Delivered];
    }

    public function stepIndex(): int
    {
        $index = array_search($this, self::trackingSteps(), true);

        return $index === false ? -1 : $index;
    }
}
