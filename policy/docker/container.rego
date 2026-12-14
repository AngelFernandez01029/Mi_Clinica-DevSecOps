package main

import rego.v1

deny contains msg if {
    input.User
    input.User == "root"
    msg := "El contenedor no debe ejecutarse como root"
}

deny contains msg if {
    not input.User
    msg := "El contenedor debe declarar un usuario no-root (USER)"
}

deny contains msg if {
    input.Privileged == true
    msg := "El contenedor no debe ejecutarse en modo privilegiado"
}
