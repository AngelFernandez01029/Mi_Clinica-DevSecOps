package main

import rego.v1

deny contains msg if {
    is_array(input)
    some i
    input[i].Cmd == "from"
    image := input[i].Value[0]
    not contains(image, ":")
    image != "scratch"
    msg := sprintf("La imagen base '%s' no declara etiqueta de versión", [image])
}

deny contains msg if {
    is_array(input)
    some i
    input[i].Cmd == "from"
    endswith(input[i].Value[0], ":latest")
    msg := "No use la etiqueta :latest en la imagen base"
}

deny contains msg if {
    is_array(input)
    not usuario_sin_privilegios
    msg := "Defina una instrucción USER distinta de root"
}

usuario_sin_privilegios if {
    some i
    input[i].Cmd == "user"
    input[i].Value[0] != "root"
}

# Regla propia: prohibir ADD con URL remota (preferir COPY o descarga verificada)
deny contains msg if {
    is_array(input)
    some i
    input[i].Cmd == "add"
    some val in input[i].Value
    regex.match(`^https?://`, val)
    msg := sprintf("No use ADD con URL remota (%s); use COPY o descargue con verificación de integridad", [val])
}
