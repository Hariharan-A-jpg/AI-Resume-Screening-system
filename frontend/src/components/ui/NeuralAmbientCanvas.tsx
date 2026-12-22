import { useEffect, useRef } from 'react';
import { useTheme } from '../../contexts/ThemeContext';

/**
 * Lightweight 60fps HTML5 Canvas neural node mesh for ambient depth.
 * Automatically pauses for prefers-reduced-motion.
 */
export function NeuralAmbientCanvas({ density = 28 }: { density?: number }) {
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const { theme } = useTheme();

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    let rafId = 0;
    let width = 0;
    let height = 0;

    interface Node {
      x: number;
      y: number;
      vx: number;
      vy: number;
      r: number;
      hue: 'violet' | 'cyan';
    }

    let nodes: Node[] = [];

    const resize = () => {
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      width = canvas.offsetWidth;
      height = canvas.offsetHeight;
      canvas.width = width * dpr;
      canvas.height = height * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      nodes = Array.from({ length: density }, (_, i) => ({
        x: Math.random() * width,
        y: Math.random() * height,
        vx: (Math.random() - 0.5) * 0.28,
        vy: (Math.random() - 0.5) * 0.28,
        r: Math.random() * 1.6 + 0.9,
        hue: i % 2 === 0 ? 'violet' : 'cyan',
      }));
    };

    const draw = () => {
      ctx.clearRect(0, 0, width, height);
      const lineAlpha = theme === 'dark' ? 0.14 : 0.08;
      const dotAlpha = theme === 'dark' ? 0.55 : 0.35;

      for (let i = 0; i < nodes.length; i++) {
        const a = nodes[i];
        a.x += a.vx;
        a.y += a.vy;
        if (a.x < 0 || a.x > width) a.vx *= -1;
        if (a.y < 0 || a.y > height) a.vy *= -1;

        for (let j = i + 1; j < nodes.length; j++) {
          const b = nodes[j];
          const dx = a.x - b.x;
          const dy = a.y - b.y;
          const dist = Math.hypot(dx, dy);
          if (dist < 140) {
            const fade = (1 - dist / 140) * lineAlpha;
            ctx.beginPath();
            ctx.strokeStyle =
              a.hue === 'violet'
                ? `rgba(139, 92, 246, ${fade})`
                : `rgba(34, 211, 238, ${fade})`;
            ctx.lineWidth = 0.9;
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.stroke();
          }
        }

        ctx.beginPath();
        ctx.fillStyle =
          a.hue === 'violet'
            ? `rgba(167, 139, 250, ${dotAlpha})`
            : `rgba(34, 211, 238, ${dotAlpha})`;
        ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2);
        ctx.fill();
      }

      rafId = requestAnimationFrame(draw);
    };

    resize();
    draw();
    window.addEventListener('resize', resize);
    return () => {
      cancelAnimationFrame(rafId);
      window.removeEventListener('resize', resize);
    };
  }, [density, theme]);

  return (
    <canvas
      ref={canvasRef}
      aria-hidden="true"
      className="pointer-events-none fixed inset-0 h-full w-full z-0 opacity-70"
    />
  );
}
