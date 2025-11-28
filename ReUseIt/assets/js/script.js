// assets/js/script.js
(function(){
	// Theme toggle with localStorage
	function applyTheme(theme){
		document.body.classList.toggle('dark', theme === 'dark');
	}
	// Expose CSRF token from meta to JS consumers
	(function(){
		const m = document.querySelector('meta[name="csrf-token"]');
		if(m && m.content) {
			window.csrf = m.content;
		}
	})();
	const saved = localStorage.getItem('theme') || 'light';
	applyTheme(saved);
	document.addEventListener('click', function(e){
		if(e.target && (e.target.id === 'themeToggle' || e.target.closest('#themeToggle'))){
			const next = document.body.classList.contains('dark') ? 'light' : 'dark';
			localStorage.setItem('theme', next);
			applyTheme(next);
		}
	});

	// Reveal on scroll
	const toReveal = [];
	function observeReveal(){
		const els = document.querySelectorAll('.card, .item, .stat');
		els.forEach(el=>{
			if(!el.classList.contains('reveal')){
				el.classList.add('reveal');
				toReveal.push(el);
			}
		});
		const io = new IntersectionObserver((entries)=>{
			entries.forEach(entry=>{
				if(entry.isIntersecting){
					entry.target.classList.add('visible');
					io.unobserve(entry.target);
				}
			});
		}, { threshold: 0.1 });
		toReveal.forEach(el=> io.observe(el));
	}
	if(document.readyState === 'loading'){
		document.addEventListener('DOMContentLoaded', observeReveal);
	}else{
		observeReveal();
	}

	// Button ripple effect
	document.addEventListener('click', function(e){
		const btn = e.target.closest('.btn');
		if(!btn) return;
		const rect = btn.getBoundingClientRect();
		const span = document.createElement('span');
		span.className = 'ripple';
		const size = Math.max(rect.width, rect.height);
		span.style.width = span.style.height = size + 'px';
		span.style.left = (e.clientX - rect.left - size/2) + 'px';
		span.style.top = (e.clientY - rect.top - size/2) + 'px';
		btn.appendChild(span);
		setTimeout(()=> span.remove(), 600);
	}, { passive: true });
})();

