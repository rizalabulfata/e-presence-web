/**
 * Web Audio API synthesizer for offline-capable sound effects.
 */
class SoundSynthesizer {
    private ctx: AudioContext | null = null;
    private isMuted: boolean = false;

    private getContext(): AudioContext | null {
        if (typeof window === 'undefined') return null;
        if (!this.ctx) {
            const AudioCtx = window.AudioContext || (window as any).webkitAudioContext;
            if (AudioCtx) {
                this.ctx = new AudioCtx();
            }
        }
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
        return this.ctx;
    }

    public setMuted(muted: boolean): void {
        this.isMuted = muted;
    }

    public isSoundMuted(): boolean {
        return this.isMuted;
    }

    private playTone(freq: number, type: OscillatorType, duration: number, delay = 0, gainLevel = 0.15): void {
        if (this.isMuted) return;
        const ctx = this.getContext();
        if (!ctx) return;

        const startTime = ctx.currentTime + delay;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = type;
        osc.frequency.setValueAtTime(freq, startTime);

        gain.gain.setValueAtTime(gainLevel, startTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(startTime);
        osc.stop(startTime + duration);
    }

    /**
     * Crisp ascending chime for on-time check-in (C5 -> E5 -> G5)
     */
    public playSuccess(): void {
        this.playTone(523.25, 'sine', 0.12, 0.0);
        this.playTone(659.25, 'sine', 0.14, 0.08);
        this.playTone(783.99, 'sine', 0.22, 0.16);
    }

    /**
     * Warm two-tone chime for late check-in (A4 -> C#5)
     */
    public playLate(): void {
        this.playTone(440.0, 'triangle', 0.16, 0.0, 0.2);
        this.playTone(554.37, 'triangle', 0.25, 0.12, 0.2);
    }

    /**
     * Descending melody for check-out (G5 -> E5 -> C5)
     */
    public playCheckout(): void {
        this.playTone(783.99, 'sine', 0.12, 0.0);
        this.playTone(659.25, 'sine', 0.14, 0.08);
        this.playTone(523.25, 'sine', 0.22, 0.16);
    }

    /**
     * Subtle warning click for debounced duplicate tap
     */
    public playDuplicate(): void {
        this.playTone(480.0, 'sine', 0.08, 0.0, 0.1);
    }

    /**
     * Low buzz for unrecognized / blocked card
     */
    public playError(): void {
        this.playTone(220.0, 'sawtooth', 0.18, 0.0, 0.2);
        this.playTone(196.0, 'sawtooth', 0.24, 0.12, 0.2);
    }
}

export const sound = new SoundSynthesizer();
