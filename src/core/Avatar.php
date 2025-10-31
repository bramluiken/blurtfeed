<?php

namespace BlurtFeed\Core;

/**
 * Avatar Calculator
 *
 * Calculates portrait/avatar dimensions and clip-path values based on:
 * - Actual photo dimensions (width x height)
 * - Desired avatar size (circle diameter)
 *
 * The avatar is displayed as a portrait with a rounded bottom:
 * - Rectangle at top (shows upper part of photo)
 * - Circle at bottom (avatar frame)
 */
class Avatar
{
    private int $photoWidth;
    private int $photoHeight;
    private int $avatarSize;
    private int $cardPadding;

    /**
     * @param int $photoWidth Actual photo width in pixels
     * @param int $photoHeight Actual photo height in pixels
     * @param int $avatarSize Desired circle diameter in pixels
     * @param int $cardPadding Card padding in pixels (default: 24px = 1.5rem)
     */
    public function __construct(int $photoWidth, int $photoHeight, int $avatarSize, int $cardPadding = 24)
    {
        $this->photoWidth = $photoWidth;
        $this->photoHeight = $photoHeight;
        $this->avatarSize = $avatarSize;
        $this->cardPadding = $cardPadding;
    }

    /**
     * Get aspect ratio of the photo
     */
    public function getAspectRatio(): float
    {
        return $this->photoWidth / $this->photoHeight;
    }

    /**
     * Get circle diameter (same as avatar size)
     */
    public function getCircleDiameter(): int
    {
        return $this->avatarSize;
    }

    /**
     * Get circle radius
     */
    public function getRadius(): float
    {
        return $this->avatarSize / 2;
    }

    /**
     * Get display height (calculated from avatar size and aspect ratio)
     */
    public function getDisplayHeight(): int
    {
        return round($this->avatarSize / $this->getAspectRatio());
    }

    /**
     * Get display width (same as avatar size)
     */
    public function getDisplayWidth(): int
    {
        return $this->avatarSize;
    }

    /**
     * Get rectangle height for clip-path (top part of portrait)
     */
    public function getRectHeight(): int
    {
        return round($this->getDisplayHeight() - $this->getRadius());
    }

    /**
     * Get circle center Y coordinate for clip-path
     */
    public function getCircleCenterY(): int
    {
        return $this->getRectHeight();
    }

    /**
     * Get circle center X coordinate for clip-path
     */
    public function getCircleCenterX(): float
    {
        return $this->getRadius();
    }

    /**
     * Get overflow amount (how much portrait extends above circle)
     */
    public function getOverflow(): int
    {
        return round($this->getDisplayHeight() - $this->getCircleDiameter());
    }

    /**
     * Get top margin for the card (overflow minus card padding)
     */
    public function getTopMargin(): int
    {
        return max($this->getOverflow() - $this->cardPadding, 0);
    }

    /**
     * Get all calculated values as an array
     */
    public function getValues(): array
    {
        return [
            'circleSize' => $this->getCircleDiameter() . 'px',
            'portraitHeight' => $this->getDisplayHeight() . 'px',
            'topMargin' => $this->getTopMargin() . 'px',
            'overflowTop' => $this->getOverflow() . 'px',
            'photoWidth' => $this->getDisplayWidth(),
            'radius' => $this->getRadius(),
            'rectHeight' => $this->getRectHeight(),
            'circleY' => $this->getCircleCenterY(),
            'circleX' => $this->getCircleCenterX(),
        ];
    }

    /**
     * Generate SVG clip-path definition
     */
    public function getClipPathSVG(): string
    {
        $width = $this->getDisplayWidth();
        $height = $this->getRectHeight();
        $cx = $this->getCircleCenterX();
        $cy = $this->getCircleCenterY();
        $r = $this->getRadius();

        return <<<SVG
<svg width="0" height="0" style="position: absolute;">
    <defs>
        <clipPath id="portrait-clip">
            <!-- Dynamically calculated from portrait settings -->
            <rect x="0" y="0" width="{$width}" height="{$height}" />
            <circle cx="{$cx}" cy="{$cy}" r="{$r}" />
        </clipPath>
    </defs>
</svg>
SVG;
    }
}
