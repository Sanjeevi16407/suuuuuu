/**
 * Buddy 3D Particle Sphere Animation
 * Renders a lightweight, interactive 3D particle sphere inside an HTML5 canvas.
 */
class Buddy3DParticles {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;

        this.ctx = this.canvas.getContext('2d');
        this.particles = [];
        this.numParticles = 220;
        this.radius = 65; // Sphere radius
        this.angleX = 0.003; // Auto rotation speeds
        this.angleY = 0.003;
        
        // Mouse positions
        this.mouseX = 0;
        this.mouseY = 0;
        this.targetAngleX = 0.003;
        this.targetAngleY = 0.003;

        this.init();
    }

    init() {
        this.resize();
        window.addEventListener('resize', () => this.resize());
        
        // Track mouse movements relative to sphere center
        window.addEventListener('mousemove', (e) => {
            const rect = this.canvas.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            
            // Adjust sphere rotation speed based on mouse distance
            this.targetAngleY = (e.clientX - centerX) * 0.00004;
            this.targetAngleX = (e.clientY - centerY) * 0.00004;
        });

        // Initialize particles scattered uniformly across sphere coordinates
        for (let i = 0; i < this.numParticles; i++) {
            const theta = Math.acos(Math.random() * 2 - 1);
            const phi = Math.random() * Math.PI * 2;

            const x = this.radius * Math.sin(theta) * Math.cos(phi);
            const y = this.radius * Math.sin(theta) * Math.sin(phi);
            const z = this.radius * Math.cos(theta);

            this.particles.push({ x, y, z });
        }

        this.animate();
    }

    resize() {
        // Adapt canvas scale to retina screens for sharp lookups
        const dpr = window.devicePixelRatio || 1;
        this.width = this.canvas.clientWidth;
        this.height = this.canvas.clientHeight;
        this.canvas.width = this.width * dpr;
        this.canvas.height = this.height * dpr;
        this.ctx.scale(dpr, dpr);
    }

    rotateX(p, angle) {
        const rad = angle;
        const cos = Math.cos(rad);
        const sin = Math.sin(rad);
        const y1 = p.y * cos - p.z * sin;
        const z1 = p.z * cos + p.y * sin;
        p.y = y1;
        p.z = z1;
    }

    rotateY(p, angle) {
        const rad = angle;
        const cos = Math.cos(rad);
        const sin = Math.sin(rad);
        const x1 = p.x * cos - p.z * sin;
        const z1 = p.z * cos + p.x * sin;
        p.x = x1;
        p.z = z1;
    }

    animate() {
        requestAnimationFrame(() => this.animate());

        // Clear canvas with trace transparency for slight motion blur effect
        this.ctx.clearRect(0, 0, this.width, this.height);

        // Smooth transition of rotation speeds
        this.angleX += (this.targetAngleX - this.angleX) * 0.05;
        this.angleY += (this.targetAngleY - this.angleY) * 0.05;

        // Draw center core glow shadow
        const grad = this.ctx.createRadialGradient(
            this.width / 2, this.height / 2, 0,
            this.width / 2, this.height / 2, this.radius
        );
        
        // Grab current theme primary color dynamically using CSS variables
        const primaryGlow = getComputedStyle(document.documentElement).getPropertyValue('--glow-primary') || '#0072ff';
        grad.addColorStop(0, primaryGlow + '30'); // 30% alpha
        grad.addColorStop(1, 'transparent');
        this.ctx.fillStyle = grad;
        this.ctx.beginPath();
        this.ctx.arc(this.width / 2, this.height / 2, this.radius, 0, Math.PI * 2);
        this.ctx.fill();

        // Project and draw particles
        const focalLength = 300;
        const centerX = this.width / 2;
        const centerY = this.height / 2;

        // Sort particles by depth (Z-index) to render background nodes correctly
        this.particles.sort((a, b) => b.z - a.z);

        for (let i = 0; i < this.particles.length; i++) {
            const p = this.particles[i];

            // Perform 3D rotation shifts
            this.rotateX(p, this.angleX);
            this.rotateY(p, this.angleY);

            // Perspective scale projections
            const scale = focalLength / (focalLength + p.z);
            const projX = p.x * scale + centerX;
            const projY = p.y * scale + centerY;

            if (projX >= 0 && projX <= this.width && projY >= 0 && projY <= this.height) {
                // Background nodes have smaller radius and lower opacity
                const particleSize = Math.max(0.5, (p.z + this.radius) / (this.radius * 2) * 2.5);
                const alpha = Math.max(0.1, (p.z + this.radius) / (this.radius * 2));
                
                // Color nodes dynamically
                this.ctx.fillStyle = primaryGlow + Math.round(alpha * 255).toString(16).padStart(2, '0');
                
                this.ctx.beginPath();
                this.ctx.arc(projX, projY, particleSize, 0, Math.PI * 2);
                this.ctx.fill();
            }
        }
    }
}
