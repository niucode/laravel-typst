#let d = json(bytes(sys.inputs.data))
#set text(font: "DejaVu Sans")
= #d.titulo
#table(columns: 2, ..d.filas.flatten())
#if "logo" in d { image(bytes(d.logo), width: 1cm) }
