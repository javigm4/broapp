import { Injectable } from '@angular/core';

export type SoundName = 'click' | 'flip' | 'pop' | 'success' | 'error' | 'coin' | 'levelUp' | 'gameOver' | 'whoosh';

/**
 * Synthesizes every sound effect on the fly with the Web Audio API — no
 * audio files to ship or license, works offline, and every call site is
 * already inside a tap/click handler, so it satisfies browsers' "audio
 * needs a user gesture first" autoplay rule for free.
 */
@Injectable({ providedIn: 'root' })
export class SoundService {
  private ctx: AudioContext | null = null;

  play(name: SoundName): void {
    try {
      const ctx = this.getContext();
      if (!ctx) return;

      switch (name) {
        case 'click':
          this.tone(ctx, 440, 0.05, 'square', 0.05);
          break;
        case 'pop':
          this.tone(ctx, 600, 0.08, 'sine', 0.14);
          break;
        case 'flip':
          this.sweep(ctx, 300, 520, 0.12, 'triangle', 0.1);
          break;
        case 'success':
          this.chord(ctx, [523.25, 659.25, 783.99], 0.18, 0.1);
          break;
        case 'coin':
          this.sweep(ctx, 700, 1200, 0.15, 'square', 0.1);
          break;
        case 'levelUp':
          this.arpeggio(ctx, [523.25, 659.25, 783.99, 1046.5], 0.09, 0.1);
          break;
        case 'error':
          this.sweep(ctx, 300, 120, 0.25, 'sawtooth', 0.13);
          break;
        case 'gameOver':
          this.sweep(ctx, 400, 80, 0.5, 'sawtooth', 0.14);
          break;
        case 'whoosh':
          this.sweep(ctx, 200, 900, 0.18, 'sine', 0.07);
          break;
      }
    } catch {
      // A sound glitch must never break gameplay.
    }
  }

  private getContext(): AudioContext | null {
    if (typeof window === 'undefined') return null;

    if (!this.ctx) {
      const AudioContextClass = window.AudioContext ?? (window as any).webkitAudioContext;
      if (!AudioContextClass) return null;
      this.ctx = new AudioContextClass();
    }

    if (this.ctx.state === 'suspended') {
      this.ctx.resume().catch(() => {});
    }

    return this.ctx;
  }

  private tone(ctx: AudioContext, freq: number, duration: number, type: OscillatorType, gain: number): void {
    const osc = ctx.createOscillator();
    const gainNode = ctx.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    gainNode.gain.setValueAtTime(gain, ctx.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
    osc.connect(gainNode).connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + duration);
  }

  private sweep(
    ctx: AudioContext,
    fromFreq: number,
    toFreq: number,
    duration: number,
    type: OscillatorType,
    gain: number
  ): void {
    const osc = ctx.createOscillator();
    const gainNode = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(fromFreq, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(Math.max(toFreq, 1), ctx.currentTime + duration);
    gainNode.gain.setValueAtTime(gain, ctx.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
    osc.connect(gainNode).connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + duration);
  }

  private chord(ctx: AudioContext, freqs: number[], duration: number, gain: number): void {
    freqs.forEach((freq) => this.tone(ctx, freq, duration, 'sine', gain));
  }

  private arpeggio(ctx: AudioContext, freqs: number[], noteDuration: number, gain: number): void {
    freqs.forEach((freq, i) => {
      const osc = ctx.createOscillator();
      const gainNode = ctx.createGain();
      osc.type = 'square';
      osc.frequency.value = freq;
      const startTime = ctx.currentTime + i * noteDuration;
      gainNode.gain.setValueAtTime(gain, startTime);
      gainNode.gain.exponentialRampToValueAtTime(0.0001, startTime + noteDuration * 0.9);
      osc.connect(gainNode).connect(ctx.destination);
      osc.start(startTime);
      osc.stop(startTime + noteDuration);
    });
  }
}
