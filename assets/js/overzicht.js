// Animaties voor het overzicht, alleen als de gebruiker beweging wil
gsap.matchMedia().add("(prefers-reduced-motion: no-preference)", () => {

  // Kerncijfers tellen op van 0 naar hun waarde
  document.querySelectorAll(".cijfer__waarde").forEach((element) => {
    const teller = { waarde: 0 };
    const eind = Number(element.dataset.waarde);
    element.textContent = "0";

    gsap.to(teller, {
      waarde: eind,
      duration: 0.8,
      ease: "power2.out",
      onUpdate: () => {
        element.textContent = Math.round(teller.waarde);
      },
    });
  });

  // Actierijen komen van onderen in beeld
  gsap.from(".actie", {
    y: 16,
    opacity: 0,
    duration: 0.4,
    stagger: 0.06,
  });

});
