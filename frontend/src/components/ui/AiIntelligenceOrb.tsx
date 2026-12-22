import { motion } from 'framer-motion';
import { BrainCircuit } from 'lucide-react';

/**
 * Animated spatial AI Intelligence Orb using pure GPU-composited rings.
 */
export function AiIntelligenceOrb({
  size = 84,
  active = false,
}: {
  size?: number;
  active?: boolean;
}) {
  return (
    <div
      className="relative inline-flex items-center justify-center shrink-0"
      style={{ width: size, height: size }}
      aria-hidden="true"
    >
      {/* Ambient outer halo */}
      <motion.div
        className="absolute inset-0 rounded-full bg-gradient-to-tr from-violet-600/35 via-indigo-500/20 to-cyan-400/35 blur-xl"
        animate={{
          scale: active ? [1, 1.18, 1] : [1, 1.08, 1],
          opacity: active ? [0.7, 1, 0.7] : [0.45, 0.7, 0.45],
        }}
        transition={{ duration: active ? 2.2 : 4, repeat: Infinity, ease: 'easeInOut' }}
      />

      {/* Outer orbital ring */}
      <motion.div
        className="absolute inset-1 rounded-full border border-violet-400/40 border-t-cyan-300/90"
        animate={{ rotate: 360 }}
        transition={{ duration: active ? 4 : 10, repeat: Infinity, ease: 'linear' }}
      />

      {/* Inner counter-rotating ring */}
      <motion.div
        className="absolute inset-3 rounded-full border border-cyan-400/30 border-b-violet-400/90"
        animate={{ rotate: -360 }}
        transition={{ duration: active ? 3 : 7, repeat: Infinity, ease: 'linear' }}
      />

      {/* Glowing core */}
      <div className="relative flex h-[54%] w-[54%] items-center justify-center rounded-full bg-gradient-to-br from-violet-600 via-indigo-600 to-cyan-500 shadow-[0_0_24px_rgba(139,92,246,0.55)] ring-1 ring-white/25">
        <BrainCircuit className="h-[52%] w-[52%] text-white" />
      </div>
    </div>
  );
}
