package main

import rego.v1

deny contains msg if {
    input.kind == "Deployment"
    c := input.spec.template.spec.containers[_]
    not c.securityContext.runAsNonRoot
    not input.spec.template.spec.securityContext.runAsNonRoot
    msg := "El pod o contenedor debe definir runAsNonRoot: true"
}

deny contains msg if {
    input.kind == "Deployment"
    c := input.spec.template.spec.containers[_]
    c.securityContext.allowPrivilegeEscalation != false
    msg := "El contenedor debe definir allowPrivilegeEscalation: false"
}

deny contains msg if {
    input.kind == "Deployment"
    c := input.spec.template.spec.containers[_]
    not c.securityContext.readOnlyRootFilesystem
    msg := "El contenedor debe definir readOnlyRootFilesystem: true"
}
